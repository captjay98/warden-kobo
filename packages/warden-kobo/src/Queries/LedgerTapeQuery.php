<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\NairaFormatter;

/** The ledger tape of one deal (console and stdio server): every entry touching its hold or paid out of it. Read-only. */
final class LedgerTapeQuery
{
    /** @return list<array{at: string, posting: int, operation: string, account: string, direction: string, amount_minor: int, amount: string}> */
    public static function forDeal(int $workspaceId, int $dealId): array
    {
        $hold = DB::table('kobo_accounts')->where(['workspace_id' => $workspaceId, 'kind' => 'hold', 'ref' => "hold:{$dealId}"])->value('id');
        if ($hold === null) {
            return [];
        }
        $postings = DB::table('kobo_entries')->where('account_id', $hold)->distinct()->pluck('posting_id');

        return DB::table('kobo_entries as e')
            ->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
            ->join('kobo_postings as p', 'p.id', '=', 'e.posting_id')
            ->whereIn('e.posting_id', $postings)->where('e.workspace_id', $workspaceId)
            ->orderBy('e.id')
            ->get(['e.created_at', 'e.posting_id', 'p.operation', 'a.kind', 'a.ref', 'e.direction', 'e.amount_minor'])
            ->map(fn (object $r): array => [
                'at' => (string) $r->created_at, 'posting' => (int) $r->posting_id, 'operation' => (string) $r->operation,
                'account' => "{$r->kind}:{$r->ref}", 'direction' => (string) $r->direction,
                'amount_minor' => (int) $r->amount_minor, 'amount' => NairaFormatter::forLedger((int) $r->amount_minor),
            ])->values()->all();
    }
}
