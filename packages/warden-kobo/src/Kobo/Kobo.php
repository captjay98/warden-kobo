<?php

declare(strict_types=1);

namespace WardenKobo\Kobo;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;
use WardenKobo\Money\Money;

/**
 * Every ledger operation runs through run() (design 4.3): one transaction, deal row then hold row
 * locked, replay by key, all legs or none.
 *
 * shortcut: the workspace is bound at construction because the Workspace model arrives in 8.1; the
 * facade will resolve it later. The key is therefore scoped as (workspace, key) as in the schema.
 */
final class Kobo
{
    public function __construct(private readonly int $workspaceId, private readonly Clock $clock)
    {
    }

    /**
     * @param  Closure(LedgerTx): array<string, mixed>  $callback  adds legs, returns the result to store
     * @return array<string, mixed>
     */
    public function run(string $key, string $operation, Closure $callback, ?int $dealId = null): array
    {
        try {
            return DB::transaction(fn () => $this->attempt($key, $operation, $callback, $dealId));
        } catch (UniqueConstraintViolationException $e) {
            // Lost a race on (workspace, key): the winner committed, so read its stored result.
            $stored = $this->stored($key);
            if ($stored === null) {
                throw $e;
            }

            return $stored;
        }
    }

    /** @return array<string, mixed> */
    private function attempt(string $key, string $operation, Closure $callback, ?int $dealId): array
    {
        if (DB::transactionLevel() === 1) {
            DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }

        if ($dealId !== null) {
            $deal = DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first();
            if ($deal === null) {
                throw new KoboException("deal {$dealId} not found in this workspace");
            }
            DB::table('kobo_holds')->where('deal_id', $dealId)->lockForUpdate()->first();
        }

        $stored = $this->stored($key);
        if ($stored !== null) {
            return $stored;
        }

        $tx = new LedgerTx();
        $result = $callback($tx);
        $legs = $this->validated($tx->legs());

        $postingId = DB::table('kobo_postings')->insertGetId([
            'workspace_id' => $this->workspaceId,
            'idempotency_key' => $key,
            'operation' => $operation,
            'result' => json_encode($result, JSON_THROW_ON_ERROR),
            'created_at' => $this->clock->now()->toDateTimeString('microsecond').'+00',
        ]);

        $now = $this->clock->now()->toDateTimeString('microsecond').'+00';
        foreach ($legs as $leg) {
            DB::table('kobo_entries')->insert($leg + ['workspace_id' => $this->workspaceId, 'posting_id' => $postingId, 'created_at' => $now]);
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    private function stored(string $key): ?array
    {
        $row = DB::table('kobo_postings')->where('workspace_id', $this->workspaceId)->where('idempotency_key', $key)->first();

        return $row === null ? null : json_decode($row->result, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<array{account_id: int, direction: string, amount_minor: int}>  $legs
     * @return list<array{account_id: int, direction: string, amount_minor: int}>
     */
    private function validated(array $legs): array
    {
        $debit = Money::zero();
        $credit = Money::zero();
        foreach ($legs as $leg) {
            if ($leg['amount_minor'] <= 0) {
                throw new KoboException('every leg amount must be a positive integer count of kobo');
            }
            if ($leg['direction'] === 'debit') {
                $debit = $debit->add(Money::kobo($leg['amount_minor']));
            } else {
                $credit = $credit->add(Money::kobo($leg['amount_minor']));
            }
        }
        if (!$debit->equals($credit)) {
            throw new KoboException("legs do not balance: debit {$debit->minor()} credit {$credit->minor()}");
        }

        return $legs;
    }
}
