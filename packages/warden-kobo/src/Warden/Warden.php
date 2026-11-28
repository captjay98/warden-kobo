<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Clock\Clock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Kobo\KoboException;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Money\Fee;
use WardenKobo\Money\Money;
use WardenKobo\Processor\ProcessorDriver;
use WardenKobo\Processor\SandboxProcessor;

/**
 * The approval gate (design 5). draft() is 4.2, approve() is 4.5, execute() is 4.6.
 *
 * shortcut: the workspace is bound at construction, as in Kobo, until the Workspace model lands in 8.1.
 * shortcut: the approver is a plain string reference until ActorRef exists.
 */
final class Warden
{
    public const DRAFT_TTL_HOURS = 24;

    /** Hours a draft stays open: config `warden-kobo.draft_ttl_hours`, else DRAFT_TTL_HOURS (also for a value below 1). */
    public static function draftTtlHours(): int
    {
        $hours = config('warden-kobo.draft_ttl_hours');

        return is_int($hours) && $hours >= 1 ? $hours : self::DRAFT_TTL_HOURS;
    }

    /** An app tags its LiveCondition services with this, and every Warden built in the app runs them (R5.4). */
    public const LIVE_CONDITIONS_TAG = 'wk.live_conditions';

    private readonly ProcessorDriver $processor;

    /** @var list<LiveCondition> */
    private array $conditions = [];

    public function __construct(
        private readonly int $workspaceId,
        private readonly Clock $clock,
        ?ProcessorDriver $processor = null,
        private readonly ?PayoutAccountResolver $resolver = null,
    ) {
        $this->processor = $processor ?? new SandboxProcessor();
        foreach (app()->tagged(self::LIVE_CONDITIONS_TAG) as $condition) {
            $this->conditions[] = $condition;
        }
    }

    /** The processor reference of a draft's charge: the account that paid, and so where a buyer refund goes (design 5.3). */
    public static function payerReference(int $workspaceId, int $draftId): string
    {
        return "ws{$workspaceId}:draft{$draftId}";
    }

    /**
     * Build the payload a draft would store, in memory and with no side effect (design 18.5): the same total and platform fee
     * calculation the apps pass to draft(). Amounts must already be integer kobo.
     *
     * @param  array<string, mixed>  $input  parties, locations, item {description, amount_minor}, carrier_fee_minor, fee_bps, payout_accounts
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException when an amount is not an integer count of kobo
     */
    public static function previewPayload(array $input): array
    {
        $item = is_array($input['item'] ?? null) ? $input['item'] : [];
        $amount = $item['amount_minor'] ?? null;
        $carrier = $input['carrier_fee_minor'] ?? null;
        $bps = $input['fee_bps'] ?? 0;
        $returnFee = $input['return_fee_minor'] ?? $carrier;
        foreach (['item.amount_minor' => $amount, 'carrier_fee_minor' => $carrier, 'fee_bps' => $bps, 'return_fee_minor' => $returnFee] as $name => $v) {
            if (! is_int($v) || $v < 0) {
                throw new \InvalidArgumentException("{$name} must be a whole, non-negative count of kobo (or basis points).");
            }
        }
        $fee = Fee::bps(Money::kobo($amount), $bps)->minor();

        return array_replace($input, [
            'item' => $item,
            'carrier_fee_minor' => $carrier,
            'return_fee_minor' => $returnFee,
            'fee_bps' => $bps,
            'platform_fee_minor' => $fee,
            'total_minor' => Money::kobo($amount)->add(Money::kobo($carrier))->minor(),
            'version' => 2,
            'windows_hours' => DealWindows::fromInput(is_array($input['windows_hours'] ?? null) ? $input['windows_hours'] : [])->toArray(),
            'kind' => 'deal',
            'extras' => $input['extras'] ?? [],
        ]);
    }

    public function registerCondition(LiveCondition $condition): void
    {
        $this->conditions[] = $condition;
    }

    /**
     * Store a proposal: canonical payload, its SHA-256 hash, a 32-byte random token, expiry 24h from the Clock (R5.1, R5.7, R14.1).
     *
     * @param  array<mixed>  $payload
     *
     * @throws NonCanonicalPayloadException when the payload holds a float or other non-canonical value
     */
    public function draft(array $payload, string $proposerRef, ?DraftOrigin $origin = null, ?string $originLabel = null, ?int $originTokenId = null, ?string $presetRef = null): Draft
    {
        $json = Canonical::encode($payload);
        $hash = hash('sha256', $json);
        // One open-draft cap for every door: app screens, the in-app agent and MCP (R20.14, design 19.5).
        DraftLimit::assertRoom($this->workspaceId, $this->clock);
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = $this->clock->now();
        $expires = $now->addHours(self::draftTtlHours());
        $origin ??= DraftOrigin::App;
        $label = $originLabel === null ? null : mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $originLabel), 0, 80);

        // origin is audit metadata beside the payload, never inside it: the same terms hash the same from every door.
        do {
            $ref = $presetRef ?? self::newRef();
            try {
                $id = (int) DB::table('warden_drafts')->insertGetId([
                    'workspace_id' => $this->workspaceId,
                    'token' => $token,
                    'payload' => $json,
                    'payload_hash' => $hash,
                    'proposer_ref' => $proposerRef,
                    'ref' => $ref,
                    'origin' => $origin->value,
                    'origin_label' => $label,
                    'origin_token_id' => $originTokenId,
                    'expires_at' => $expires->toIso8601String(),
                    'created_at' => $now->toIso8601String(),
                ]);
                $inserted = true;
            } catch (UniqueConstraintViolationException $e) {
                if (! str_contains($e->getMessage(), 'ref')) {
                    throw $e;
                }
                if ($presetRef !== null) {
                    throw new \RuntimeException("draft ref {$presetRef} is already taken");
                }
                $inserted = false;
            }
        } while (! $inserted);

        return new Draft($id, $this->workspaceId, $token, $payload, $hash, $proposerRef, $expires, $ref, $origin->value, $label);
    }

    /** Random Crockford base32, 12 characters: the handle tools use for a draft. Not a capability (design 19.5). */
    private static function newRef(): string
    {
        return DraftRef::generate();
    }

    /** The draft behind a deal link, looked up inside this workspace only; null for another workspace or an unknown token. */
    public function draftByToken(string $token): ?Draft
    {
        $row = DB::table('warden_drafts')->where('workspace_id', $this->workspaceId)->where('token', $token)->first();

        return $row === null ? null : self::draftFromRow($row);
    }

    public function draftByRef(string $ref): ?Draft
    {
        $row = DB::table('warden_drafts')->where('workspace_id', $this->workspaceId)->where('ref', $ref)->first();

        return $row === null ? null : self::draftFromRow($row);
    }

    private static function draftFromRow(object $row): Draft
    {
        return new Draft(
            (int) $row->id, (int) $row->workspace_id, (string) $row->token,
            json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR), (string) $row->payload_hash,
            (string) $row->proposer_ref, CarbonImmutable::parse($row->expires_at)->utc(), $row->ref, (string) $row->origin, $row->origin_label,
        );
    }

    public function workspaceId(): int
    {
        return $this->workspaceId;
    }

    /**
     * Cancel an open draft (design 19.5): lock it, refuse one that is approved, cancelled or expired, mark it cancelled and
     * write a `reject_draft` event. It never touches the ledger. A repeat with the same key does nothing more.
     *
     * @throws DraftNotOpenException
     */
    public function cancelDraft(Draft $draft, string $actorRef, string $key, ?string $replacedByRef = null, string $actorRole = 'proposer', ?int $actorUserId = null): void
    {
        DB::transaction(function () use ($draft, $actorRef, $key, $replacedByRef, $actorRole, $actorUserId): void {
            $row = DB::table('warden_drafts')->where('id', $draft->id)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first();
            if ($row === null) {
                throw new RuntimeException("draft {$draft->id} not found in this workspace");
            }
            if (DB::table('escrow_events')->where('workspace_id', $this->workspaceId)->where('idempotency_key', $key)->exists()) {
                return;
            }
            $now = $this->clock->now();
            if (DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                throw new DraftNotOpenException("draft {$draft->id} is already approved");
            }
            if ($row->cancelled_at !== null) {
                throw new DraftNotOpenException("draft {$draft->id} is already cancelled");
            }
            if (! $now->lessThan(CarbonImmutable::parse($row->expires_at))) {
                throw new DraftNotOpenException("draft {$draft->id} has expired");
            }
            $to = TransitionTable::target(DealState::Drafted, EscrowEvent::RejectDraft);

            DB::table('warden_drafts')->where('id', $draft->id)->update(['cancelled_at' => $now->toIso8601String()]);
            DB::table('escrow_events')->insert([
                'workspace_id' => $this->workspaceId, 'deal_id' => null, 'draft_id' => $draft->id,
                'from_state' => DealState::Drafted->value, 'to_state' => $to->value, 'event' => EscrowEvent::RejectDraft->value,
                'actor_role' => $actorRole, 'actor_user_id' => $actorUserId, 'idempotency_key' => $key,
                'result' => json_encode(['draft_id' => $draft->id, 'event' => 'reject_draft', 'to' => $to->value], JSON_THROW_ON_ERROR),
                'meta' => $replacedByRef === null ? null : json_encode(['replaced_by' => $replacedByRef], JSON_THROW_ON_ERROR),
                'created_at' => $now->toIso8601String(),
            ]);
        });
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

            if ($row->cancelled_at !== null) {
                throw new DraftNotOpenException("draft {$draft->id} was cancelled");
            }

            $now = $this->clock->now();
            if (! $now->lessThan(CarbonImmutable::parse($row->expires_at))) {
                throw new DraftExpiredException("draft {$draft->id} expired at {$row->expires_at}");
            }
            if (! hash_equals((string) $row->payload_hash, $hash)) {
                throw new PayloadHashMismatchException('the approved hash is not the stored payload hash');
            }

            $payload = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);
            // The stored payload must still be the one that was hashed: a change made before approval is refused (R14.2).
            if (! hash_equals((string) $row->payload_hash, Canonical::hash($payload))) {
                throw new PayloadHashMismatchException('the stored payload changed after it was drafted');
            }
            $total = $payload['total_minor'] ?? null;
            if (! is_int($total)) {
                throw new RuntimeException('payload has no integer total_minor');
            }

            $charge = $this->processor->charge(Money::kobo($total), self::payerReference($this->workspaceId, $draft->id));

            DB::table('warden_approvals')->insert([
                'workspace_id' => $this->workspaceId,
                'draft_id' => $draft->id,
                'approved_hash' => $hash,
                'approver_ref' => $approverRef,
                'approved_at' => $now->toIso8601String(),
            ]);

            $deal = Deal::createFunded($this->workspaceId, $draft->id, $this->clock, DealWindows::fromPayload($payload));
            $key = "fund:{$charge->chargeId}";
            (new Kobo($this->workspaceId, $this->clock))->placeHold($deal->id, $total, $key);

            // A key already used returns its stored result without placing; without a hold for this deal the funding is void.
            if (! DB::table('kobo_holds')->where('deal_id', $deal->id)->exists()) {
                throw new RuntimeException("funding key {$key} was already used and no hold exists for deal {$deal->id}");
            }

            return $deal;
        });
    }

    /**
     * The only path that moves money out of a hold (design 5.3). In one transaction under the deal-row lock: recompute the
     * payload hash (Standard), re-resolve live payout fingerprints, check the hold, run live conditions (Standard), then post
     * the plan. Any failed check throws WardenTamperException and rolls back, so zero rows are written. A repeat of a key
     * that already posted skips the checks and returns without writing.
     *
     * @param  list<string>  $confirmedRoles  payees whose changed payout account a person confirmed (resolver only)
     * @return array{replayed: bool}
     *
     * @throws WardenTamperException
     */
    public function execute(Deal $deal, MoneyPlan $plan, string $key, ExecuteProfile $profile = ExecuteProfile::Standard, array $confirmedRoles = []): array
    {
        return DB::transaction(function () use ($deal, $plan, $key, $profile, $confirmedRoles): array {
            $row = DB::table('escrow_deals')->where('id', $deal->id)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first();
            if ($row === null) {
                throw new RuntimeException("deal {$deal->id} not found in this workspace");
            }

            $kobo = new Kobo($this->workspaceId, $this->clock);
            $subKeys = ["{$key}:release", "{$key}:capture", "{$key}:refund", "{$key}:freeze"];
            if (DB::table('kobo_postings')->where('workspace_id', $this->workspaceId)->whereIn('idempotency_key', $subKeys)->exists()) {
                return ['replayed' => true];
            }

            $draft = DB::table('warden_drafts')->where('id', $deal->draftId)->first();
            $approval = DB::table('warden_approvals')->where('draft_id', $deal->draftId)->first();
            if ($draft === null || $approval === null) {
                throw new WardenTamperException('approval', 'no approved draft for this deal');
            }
            /** @var array<string, mixed> $payload */
            $payload = json_decode((string) $draft->payload, true, 512, JSON_THROW_ON_ERROR);

            if ($profile === ExecuteProfile::Standard && ! hash_equals((string) $approval->approved_hash, Canonical::hash($payload))) {
                throw new WardenTamperException('payload');
            }

            $this->recheckPayoutAccounts($deal, $payload, $plan, $confirmedRoles);

            $state = DealState::from((string) $row->state);
            if ($profile === ExecuteProfile::Standard && $state === DealState::DisputedPendingResolution) {
                throw new WardenTamperException('deal_state', "deal is {$state->value}");
            }
            try {
                $snapshot = $kobo->snapshot($deal->id);
            } catch (KoboException $e) {
                throw new WardenTamperException('hold', $e->getMessage());
            }
            if ($plan->total() > $snapshot['remaining'] || ($plan->releaseFrozen === false && $plan->total() > $snapshot['available'])) {
                throw new WardenTamperException('hold', 'plan exceeds the money that may be drawn');
            }

            if ($profile === ExecuteProfile::Standard) {
                foreach ($this->conditions as $condition) {
                    if (! $condition->check($deal, $payload, $plan)) {
                        throw new WardenTamperException($condition->name());
                    }
                }
            }

            if ($plan->releaseFrozen) {
                $kobo->releaseFrozen($deal->id, "{$key}:release");
            }
            if ($plan->captures !== []) {
                $legs = array_map(fn (array $c): array => [
                    'kind' => $c['role'] === 'platform' ? 'platform_fee' : 'party',
                    'ref' => $c['ref'],
                    'amount_minor' => $c['amount_minor'],
                ], $plan->captures);
                $kobo->capture($deal->id, $legs, "{$key}:capture");
            }
            if ($plan->refundMinor > 0) {
                $kobo->refund($deal->id, $plan->refundMinor, (string) $plan->refundRef, "{$key}:refund");
            }
            if ($plan->freezeMinor > 0) {
                $kobo->freeze($deal->id, $plan->freezeMinor, "{$key}:freeze");
            }

            return ['replayed' => false];
        });
    }

    /**
     * Only payees this plan actually pays are re-checked.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $confirmedRoles
     */
    private function recheckPayoutAccounts(Deal $deal, array $payload, MoneyPlan $plan, array $confirmedRoles): void
    {
        $paid = array_map(fn (array $c): string => $c['role'], $plan->captures);
        $approved = $payload['payout_accounts'] ?? [];
        if (! is_array($approved) || $approved === []) {
            return;
        }
        if ($this->resolver === null) {
            throw new WardenTamperException('payout_account', 'no PayoutAccountResolver is configured');
        }
        foreach ($approved as $role => $fingerprint) {
            if (! in_array((string) $role, $paid, true) || in_array((string) $role, $confirmedRoles, true)) {
                continue;
            }
            if (! hash_equals((string) $fingerprint, $this->resolver->fingerprint((string) $deal->id, (string) $role))) {
                throw new WardenTamperException('payout_account', "for {$role}");
            }
        }
    }
}
