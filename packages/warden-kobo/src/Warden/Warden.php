<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Clock\Clock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Money\Money;
use WardenKobo\Processor\ProcessorDriver;
use WardenKobo\Processor\SandboxProcessor;

/**
 * The approval gate (design 5). draft() is 4.2, approve() is 4.5; execute() follows in 4.6.
 *
 * shortcut: the workspace is bound at construction, as in Kobo, until the Workspace model lands in 8.1.
 * shortcut: the approver is a plain string reference until ActorRef exists.
 */
final class Warden
{
    public const DRAFT_TTL_HOURS = 24;

    private readonly ProcessorDriver $processor;

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock, ?ProcessorDriver $processor = null)
    {
        $this->processor = $processor ?? new SandboxProcessor();
    }

    /**
     * Store a proposal: canonical payload, its SHA-256 hash, a 32-byte random token, expiry 24h from the Clock (R5.1, R5.7, R14.1).
     *
     * @param  array<mixed>  $payload
     *
     * @throws NonCanonicalPayloadException when the payload holds a float or other non-canonical value
     */
    public function draft(array $payload, string $proposerRef): Draft
    {
        $json = Canonical::encode($payload);
        $hash = hash('sha256', $json);
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = $this->clock->now();
        $expires = $now->addHours(self::DRAFT_TTL_HOURS);

        $id = (int) DB::table('warden_drafts')->insertGetId([
            'workspace_id' => $this->workspaceId,
            'token' => $token,
            'payload' => $json,
            'payload_hash' => $hash,
            'proposer_ref' => $proposerRef,
            'expires_at' => $expires->toIso8601String(),
            'created_at' => $now->toIso8601String(),
        ]);

        return new Draft($id, $this->workspaceId, $token, $payload, $hash, $proposerRef, $expires);
    }

    /**
     * Approve the exact payload hash and fund atomically (R5.2, R5.7): lock the draft, refuse an expired draft or a wrong
     * hash, charge the sandbox processor, record the approval, create the deal in `funded` (24h dispatch deadline from the
     * Clock) and place the hold under key `fund:{charge_id}`. Any failure rolls all of it back. A repeat returns the same deal.
     *
     * @throws DraftExpiredException
     * @throws PayloadHashMismatchException
     */
    public function approve(Draft $draft, string $hash, string $approverRef): Deal
    {
        return DB::transaction(function () use ($draft, $hash, $approverRef): Deal {
            $row = DB::table('warden_drafts')->where('id', $draft->id)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first();
            if ($row === null) {
                throw new RuntimeException("draft {$draft->id} not found in this workspace");
            }

            if (DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                $existing = Deal::findByDraft($this->workspaceId, $draft->id);
                if ($existing === null) {
                    throw new RuntimeException("draft {$draft->id} is approved but has no deal");
                }

                return $existing;
            }

            $now = $this->clock->now();
            if (! $now->lessThan(CarbonImmutable::parse($row->expires_at))) {
                throw new DraftExpiredException("draft {$draft->id} expired at {$row->expires_at}");
            }
            if (! hash_equals((string) $row->payload_hash, $hash)) {
                throw new PayloadHashMismatchException('the approved hash is not the stored payload hash');
            }

            $payload = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);
            $total = $payload['total_minor'] ?? null;
            if (! is_int($total)) {
                throw new RuntimeException('payload has no integer total_minor');
            }

            $charge = $this->processor->charge(Money::kobo($total), "ws{$this->workspaceId}:draft{$draft->id}");

            DB::table('warden_approvals')->insert([
                'workspace_id' => $this->workspaceId,
                'draft_id' => $draft->id,
                'approved_hash' => $hash,
                'approver_ref' => $approverRef,
                'approved_at' => $now->toIso8601String(),
            ]);

            $deal = Deal::createFunded($this->workspaceId, $draft->id, $this->clock);
            $key = "fund:{$charge->chargeId}";
            (new Kobo($this->workspaceId, $this->clock))->placeHold($deal->id, $total, $key);

            // A key already used returns its stored result without placing; without a hold for this deal the funding is void.
            if (! DB::table('kobo_holds')->where('deal_id', $deal->id)->exists()) {
                throw new RuntimeException("funding key {$key} was already used and no hold exists for deal {$deal->id}");
            }

            return $deal;
        });
    }
}
