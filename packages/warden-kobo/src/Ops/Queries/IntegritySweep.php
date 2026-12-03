<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Queries\LedgerVerifier;

/** Ledger Integrity Card: LedgerVerifier over the workspace's newest deals (capped), BALANCED or DRIFT with the failing refs. */
final class IntegritySweep
{
    public const CAP = 500;

    /** @return array{status: string, checked: int, total: int, failing: list<string>} */
    public static function run(int $workspaceId): array
    {
        $total = (int) DB::table('escrow_deals')->where('workspace_id', $workspaceId)->count();
        $deals = DB::table('escrow_deals as d')->leftJoin('warden_drafts as dr', 'dr.id', '=', 'd.draft_id')
            ->where('d.workspace_id', $workspaceId)->orderBy('d.id', 'desc')->limit(self::CAP)->get(['d.id', 'dr.ref']);
        $failing = [];
        foreach ($deals as $deal) {
            if (! LedgerVerifier::verify($workspaceId, (int) $deal->id)['ok']) {
                $failing[] = (string) ($deal->ref ?? 'deal-'.$deal->id);
            }
        }

        return ['status' => $failing === [] ? 'BALANCED' : 'DRIFT', 'checked' => $deals->count(), 'total' => $total, 'failing' => array_slice($failing, 0, 20)];
    }
}
