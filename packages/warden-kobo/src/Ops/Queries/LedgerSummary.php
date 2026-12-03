<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\NairaFormatter;

/** Account totals by kind (credits minus debits) and the active holds. Integer sums only. */
final class LedgerSummary
{
    /** @return array{accounts: list<array{kind: string, accounts: int, credit: string, debit: string}>, holds: array{count: int, remaining: string}} */
    public static function build(int $workspaceId): array
    {
        $rows = DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->where('e.workspace_id', $workspaceId)
            ->groupBy('a.kind')->orderBy('a.kind')
            ->selectRaw("a.kind, count(distinct a.id) as accounts, coalesce(sum(case when e.direction = 'credit' then e.amount_minor else 0 end), 0) as credit, coalesce(sum(case when e.direction = 'debit' then e.amount_minor else 0 end), 0) as debit")
            ->get();
        $accounts = $rows->map(fn (object $r): array => [
            'kind' => (string) $r->kind, 'accounts' => (int) $r->accounts,
            'credit' => NairaFormatter::forConsole((int) $r->credit), 'debit' => NairaFormatter::forConsole((int) $r->debit),
        ])->values()->all();
        $holds = DB::table('kobo_holds')->where('workspace_id', $workspaceId)->where('status', 'active');

        return ['accounts' => $accounts, 'holds' => ['count' => (clone $holds)->count(), 'remaining' => NairaFormatter::forConsole((int) $holds->sum('remaining_minor'))]];
    }
}
