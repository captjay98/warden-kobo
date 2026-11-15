<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Illuminate\Support\Facades\DB;

/** Every ledger invariant of design 4.2, read from real rows. Shared by the P1 property tests. */
final class LedgerInvariants
{
    /** Returns a failure message or null. */
    public static function violation(int $ws): ?string
    {
        $bad = DB::select("SELECT posting_id FROM kobo_entries GROUP BY posting_id HAVING SUM(CASE WHEN direction = 'debit' THEN amount_minor ELSE -amount_minor END) <> 0");
        if ($bad !== []) {
            return 'unbalanced posting '.$bad[0]->posting_id;
        }
        $totals = DB::selectOne("SELECT COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount_minor ELSE 0 END), 0) AS d, COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE 0 END), 0) AS c FROM kobo_entries");
        if ((int) $totals->d !== (int) $totals->c) {
            return "global debit {$totals->d} != credit {$totals->c}";
        }

        $net = fn (string $kind) => (int) DB::selectOne(
            "SELECT COALESCE(SUM(CASE WHEN e.direction = 'credit' THEN e.amount_minor ELSE -e.amount_minor END), 0) AS n FROM kobo_entries e JOIN kobo_accounts a ON a.id = e.account_id WHERE a.workspace_id = ? AND a.kind = ?",
            [$ws, $kind]
        )->n;

        $holdsRemaining = 0;
        foreach (DB::table('kobo_holds')->where('workspace_id', $ws)->get() as $h) {
            $placed = (int) $h->placed_minor;
            $remaining = (int) $h->remaining_minor;
            $frozen = (int) $h->frozen_minor;
            $acct = (int) DB::table('kobo_accounts')->where(['workspace_id' => $ws, 'kind' => 'hold', 'ref' => "hold:{$h->deal_id}"])->value('id');
            $out = (int) DB::table('kobo_entries')->where('account_id', $acct)->where('direction', 'debit')->sum('amount_minor');
            if ($placed !== $remaining + $out) {
                return "hold {$h->deal_id}: placed {$placed} != remaining {$remaining} + paid out/refunded {$out}";
            }
            if ($frozen < 0 || $frozen > $remaining) {
                return "hold {$h->deal_id}: frozen {$frozen} outside 0..{$remaining}";
            }
            if ($h->status === 'closed' && $remaining !== 0) {
                return "hold {$h->deal_id}: closed with {$remaining} remaining";
            }
            $holdsRemaining += $remaining;
        }

        $totalIn = -$net('processor_clearing');
        $spread = $holdsRemaining + $net('party') + $net('platform_fee');
        if ($totalIn !== $spread) {
            return "total_in {$totalIn} != holds+parties+fee {$spread}";
        }
        if ($net('hold') !== $holdsRemaining) {
            return "hold accounts {$net('hold')} != hold rows {$holdsRemaining}";
        }

        return null;
    }
}
