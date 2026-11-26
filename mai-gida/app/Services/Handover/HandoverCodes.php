<?php

declare(strict_types=1);

namespace App\Services\Handover;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Clock\Clock;
use WardenKobo\Escrow\CodeEntry;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\CodeLockedException;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\InvalidCodeException;

/**
 * The tenant's Reject Code (MG-R7.3).
 *
 * The package `CodeEntry` maps every non-`release` code straight to `reject_parcel` (Row 10, the
 * parcel-return model: `arrived` -> `rejected_in_return_transit`). MaiGida's reject is Row 18
 * `reject_no_return` (no return leg, 100% back to the tenant, ₦0 to the agent), and `packages/`
 * is off limits, so this thin verifier checks the code against the package's own hashed rows with
 * the package's own `CodeIssuer::hash` and consumes it, and Row 18 is then applied through
 * `PartyGate` — the same route `CodeEntry` itself uses to apply its event through `Escrow`.
 *
 * Same storage, same HMAC, same lockout as the package (R7.1-R7.4): plaintext codes exist only in
 * the return value of `PartyGate::issueCodes()`, and nothing here logs, echoes or stores them.
 */
final class HandoverCodes
{
    public function __construct(private readonly int $workspaceId, private readonly Clock $clock) {}

    /**
     * Check the letting's Reject Code and commit the attempt. A wrong code counts against the
     * package's `escrow_code_attempts` row before throwing, exactly as `CodeEntry` does; the
     * returned row is consumed only once the event itself has been applied.
     *
     * @throws CodesNotOpenException the deal has left `arrived`
     * @throws CodeLockedException five wrong codes in a row
     * @throws InvalidCodeException the code does not match
     */
    public function verifyReject(int $dealId, string $code): object
    {
        return DB::transaction(fn (): object => $this->match($dealId, $code));
    }

    /** Single-use (R7.3): the entered code can never be entered again. */
    public function consume(object $codeRow): void
    {
        DB::table('escrow_codes')
            ->where('id', (int) $codeRow->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => $this->clock->now()->toIso8601String()]);

        DB::table('escrow_code_attempts')
            ->where('deal_id', (int) $codeRow->deal_id)
            ->update(['failed_count' => 0, 'locked_until' => null]);
    }

    private function match(int $dealId, string $code): object
    {
        $deal = DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first()
            ?? throw new RuntimeException("deal {$dealId} not found in this workspace");
        if ($deal->state !== DealState::Arrived->value) {
            throw new CodesNotOpenException("deal {$dealId} is {$deal->state}; no code is valid");
        }

        $now = $this->clock->now();
        DB::table('escrow_code_attempts')->insertOrIgnore(['workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'failed_count' => 0]);
        $attempts = DB::table('escrow_code_attempts')->where('deal_id', $dealId)->lockForUpdate()->first();
        if ($attempts->locked_until !== null && $now->lessThan(CarbonImmutable::parse($attempts->locked_until))) {
            throw new CodeLockedException(CarbonImmutable::parse($attempts->locked_until));
        }

        foreach (DB::table('escrow_codes')->where('deal_id', $dealId)->where('kind', 'reject')->whereNull('consumed_at')->whereNull('revoked_at')->get() as $row) {
            if (hash_equals((string) $row->code_hash, CodeIssuer::hash((string) $row->salt, $code))) {
                return $row;
            }
        }

        $failed = (int) $attempts->failed_count + 1;
        if ($failed >= CodeEntry::MAX_FAILURES) {
            DB::table('escrow_code_attempts')->where('deal_id', $dealId)->update([
                'failed_count' => 0,
                'locked_until' => $now->addMinutes(CodeEntry::LOCK_MINUTES)->toIso8601String(),
            ]);

            throw new InvalidCodeException(0);
        }
        DB::table('escrow_code_attempts')->where('deal_id', $dealId)->update(['failed_count' => $failed]);

        throw new InvalidCodeException(CodeEntry::MAX_FAILURES - $failed);
    }
}
