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

    /**
     * Reserve money for a deal: debit processor_clearing, credit hold:{deal}. One hold per deal.
     *
     * @return array<string, mixed>
     */
    public function placeHold(int $dealId, int $amountMinor, string $key): array
    {
        return $this->run($key, 'placeHold', function (LedgerTx $tx) use ($dealId, $amountMinor): array {
            if ($amountMinor <= 0) {
                throw new KoboException('a hold must be a positive integer count of kobo');
            }
            if (DB::table('kobo_holds')->where('deal_id', $dealId)->exists()) {
                throw new KoboException("deal {$dealId} already has a hold");
            }
            $tx->debit($this->account('processor_clearing', 'clearing'), $amountMinor);
            $tx->credit($this->account('hold', "hold:{$dealId}"), $amountMinor);
            $at = $this->stamp();
            DB::table('kobo_holds')->insert([
                'workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'placed_minor' => $amountMinor,
                'remaining_minor' => $amountMinor, 'frozen_minor' => 0, 'status' => 'active', 'created_at' => $at, 'updated_at' => $at,
            ]);

            return ['placed_minor' => $amountMinor];
        }, $dealId);
    }

    /**
     * Pay out of the hold to N legs, all or none. A leg is ['kind' => 'party'|'platform_fee', 'ref' => string, 'amount_minor' => int].
     *
     * @param  list<array{kind: string, ref: string, amount_minor: int}>  $legs
     * @return array<string, mixed>
     */
    public function capture(int $dealId, array $legs, string $key, bool $fromFrozen = false): array
    {
        return $this->run($key, 'capture', function (LedgerTx $tx) use ($dealId, $legs, $fromFrozen): array {
            if ($legs === []) {
                throw new KoboException('a capture needs at least one leg');
            }
            $total = 0;
            foreach ($legs as $leg) {
                if (!in_array($leg['kind'], ['party', 'platform_fee'], true)) {
                    throw new KoboException("a capture leg cannot pay into a {$leg['kind']} account");
                }
                if ($leg['amount_minor'] <= 0) {
                    throw new KoboException('every leg amount must be a positive integer count of kobo');
                }
                $total = Money::kobo($total)->add(Money::kobo($leg['amount_minor']))->minor();
            }
            $this->draw($dealId, $total, $fromFrozen);
            $tx->debit($this->account('hold', "hold:{$dealId}"), $total);
            foreach ($legs as $leg) {
                $tx->credit($this->account($leg['kind'], $leg['ref']), $leg['amount_minor']);
            }

            return ['captured_minor' => $total, 'legs' => count($legs)];
        }, $dealId);
    }

    /** @return array<string, mixed> */
    public function refund(int $dealId, int $amountMinor, string $buyerRef, string $key, bool $fromFrozen = false): array
    {
        return $this->run($key, 'refund', function (LedgerTx $tx) use ($dealId, $amountMinor, $buyerRef, $fromFrozen): array {
            if ($amountMinor <= 0) {
                throw new KoboException('a refund must be a positive integer count of kobo');
            }
            $this->draw($dealId, $amountMinor, $fromFrozen);
            $tx->debit($this->account('hold', "hold:{$dealId}"), $amountMinor);
            $tx->credit($this->account('party', $buyerRef), $amountMinor);

            return ['refunded_minor' => $amountMinor];
        }, $dealId);
    }

    /**
     * Make $amountMinor of the remaining hold unspendable by ordinary operations. No ledger entries.
     *
     * @return array<string, mixed>
     */
    public function freeze(int $dealId, int $amountMinor, string $key): array
    {
        return $this->run($key, 'freeze', function () use ($dealId, $amountMinor): array {
            $hold = $this->hold($dealId);
            if ($amountMinor <= 0 || $amountMinor > (int) $hold->remaining_minor) {
                throw new KoboException('freeze must be between 1 and the remaining hold');
            }
            DB::table('kobo_holds')->where('id', $hold->id)->update(['frozen_minor' => $amountMinor, 'updated_at' => $this->stamp()]);

            return ['frozen_minor' => $amountMinor];
        }, $dealId);
    }

    /** @return array<string, mixed> */
    public function releaseFrozen(int $dealId, string $key): array
    {
        return $this->run($key, 'releaseFrozen', function () use ($dealId): array {
            $hold = $this->hold($dealId);
            DB::table('kobo_holds')->where('id', $hold->id)->update(['frozen_minor' => 0, 'updated_at' => $this->stamp()]);

            return ['released_frozen_minor' => (int) $hold->frozen_minor];
        }, $dealId);
    }

    /** @return array{placed: int, remaining: int, available: int, frozen: int} */
    public function snapshot(int $dealId): array
    {
        $hold = DB::table('kobo_holds')->where('workspace_id', $this->workspaceId)->where('deal_id', $dealId)->first();
        if ($hold === null) {
            throw new KoboException("deal {$dealId} has no hold");
        }

        return [
            'placed' => (int) $hold->placed_minor,
            'remaining' => (int) $hold->remaining_minor,
            'available' => (int) $hold->remaining_minor - (int) $hold->frozen_minor,
            'frozen' => (int) $hold->frozen_minor,
        ];
    }

    /** Take $total out of the hold; ordinary calls may use only available, FromFrozen may use all of remaining. */
    private function draw(int $dealId, int $total, bool $fromFrozen): void
    {
        $hold = $this->hold($dealId);
        $remaining = (int) $hold->remaining_minor;
        $frozen = (int) $hold->frozen_minor;
        $limit = $fromFrozen ? $remaining : $remaining - $frozen;
        if ($total > $limit) {
            throw new KoboException("amount {$total} exceeds the {$limit} kobo that can be drawn");
        }
        $newRemaining = $remaining - $total;
        $newFrozen = min($frozen, $newRemaining);
        DB::table('kobo_holds')->where('id', $hold->id)->update([
            'remaining_minor' => $newRemaining,
            'frozen_minor' => $newFrozen,
            'status' => $newRemaining === 0 ? 'closed' : 'active',
            'updated_at' => $this->stamp(),
        ]);
    }

    private function hold(int $dealId): object
    {
        $hold = DB::table('kobo_holds')->where('workspace_id', $this->workspaceId)->where('deal_id', $dealId)->lockForUpdate()->first();
        if ($hold === null) {
            throw new KoboException("deal {$dealId} has no hold");
        }
        if ($hold->status !== 'active') {
            throw new KoboException("the hold of deal {$dealId} is closed");
        }

        return $hold;
    }

    private function account(string $kind, string $ref): int
    {
        $row = ['workspace_id' => $this->workspaceId, 'kind' => $kind, 'ref' => $ref];
        DB::table('kobo_accounts')->insertOrIgnore($row);

        return (int) DB::table('kobo_accounts')->where($row)->value('id');
    }

    private function stamp(): string
    {
        return $this->clock->now()->toDateTimeString('microsecond').'+00';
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
