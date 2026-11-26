<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Clock\Clock;

/**
 * The carrier enters a code (design 6.5). A match applies `release`, or the reject event (default `reject_parcel`; a caller may pass `reject_no_return`, Row 18), through Escrow::apply; a wrong
 * entry is counted and committed before the exception is thrown; the fifth in a row locks entry for 15 minutes.
 */
final class CodeEntry
{
    public const MAX_FAILURES = 5;

    public const LOCK_MINUTES = 15;

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock, private readonly Escrow $escrow)
    {
    }

    /**
     * @param  EscrowEvent  $rejectEvent  what a matching Reject Code applies: RejectParcel (return leg) or RejectNoReturn (Row 18)
     * @return array<string, mixed> the stored result of the release or reject event
     *
     * @throws CodesNotOpenException
     * @throws CodeLockedException
     * @throws InvalidCodeException
     */
    public function enter(int $dealId, string $code, string $key, ?int $actorUserId = null, EscrowEvent $rejectEvent = EscrowEvent::RejectParcel): array
    {
        $stored = DB::table('escrow_events')->where('workspace_id', $this->workspaceId)->where('idempotency_key', $key)->first();
        if ($stored !== null) {
            return json_decode((string) $stored->result, true, 512, JSON_THROW_ON_ERROR);
        }

        $verdict = DB::transaction(fn (): array => $this->verify($dealId, $code));
        if ($verdict['error'] instanceof \Throwable) {
            throw $verdict['error'];
        }

        $event = $verdict['kind'] === 'release' ? EscrowEvent::Release : $rejectEvent;
        $result = $this->escrow->apply($dealId, $event, 'carrier', $key, [], $actorUserId);

        DB::table('escrow_codes')->where('id', $verdict['code_id'])->update(['consumed_at' => $this->clock->now()->toIso8601String()]);
        DB::table('escrow_code_attempts')->where('deal_id', $dealId)->update(['failed_count' => 0, 'locked_until' => null]);

        return $result;
    }

    /** @return array{error: ?\Throwable, kind?: string, code_id?: int} */
    private function verify(int $dealId, string $code): array
    {
        $deal = DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first()
            ?? throw new RuntimeException("deal {$dealId} not found in this workspace");
        if ($deal->state !== DealState::Arrived->value) {
            return ['error' => new CodesNotOpenException("deal {$dealId} is {$deal->state}; no code is valid")];
        }

        $now = $this->clock->now();
        DB::table('escrow_code_attempts')->insertOrIgnore(['workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'failed_count' => 0]);
        $attempts = DB::table('escrow_code_attempts')->where('deal_id', $dealId)->lockForUpdate()->first();
        if ($attempts->locked_until !== null && $now->lessThan(CarbonImmutable::parse($attempts->locked_until))) {
            return ['error' => new CodeLockedException(CarbonImmutable::parse($attempts->locked_until))];
        }

        $match = null;
        foreach (DB::table('escrow_codes')->where('deal_id', $dealId)->whereNull('consumed_at')->whereNull('revoked_at')->get() as $row) {
            if (hash_equals((string) $row->code_hash, CodeIssuer::hash((string) $row->salt, $code))) {
                $match = $row;
            }
        }
        if ($match !== null) {
            return ['error' => null, 'kind' => (string) $match->kind, 'code_id' => (int) $match->id];
        }

        $failed = (int) $attempts->failed_count + 1;
        if ($failed >= self::MAX_FAILURES) {
            $until = $now->addMinutes(self::LOCK_MINUTES);
            DB::table('escrow_code_attempts')->where('deal_id', $dealId)->update(['failed_count' => 0, 'locked_until' => $until->toIso8601String()]);

            return ['error' => new InvalidCodeException(0)];
        }
        DB::table('escrow_code_attempts')->where('deal_id', $dealId)->update(['failed_count' => $failed]);

        return ['error' => new InvalidCodeException(self::MAX_FAILURES - $failed)];
    }
}
