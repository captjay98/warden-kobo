<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Data;

use Illuminate\Support\Facades\DB;

/**
 * Read-only: the accepted seller to carrier links of one workspace, for an app's own ops tab. Names and dates only; no invite
 * id, token or phone. The workspace comes from the caller's OpsContext, never from a request.
 */
final class CarrierLinkRows
{
    /** @return list<array{seller: string, carrier: string, is_default: bool, accepted_at: string}> */
    public static function forWorkspace(int $workspaceId, int $limit = 200): array
    {
        return DB::table('wk_carrier_links as l')
            ->join('users as s', 's.id', '=', 'l.seller_user_id')
            ->join('users as c', 'c.id', '=', 'l.carrier_user_id')
            ->where('l.workspace_id', $workspaceId)
            ->orderByDesc('l.id')->limit($limit)
            ->get(['s.name as seller', 'c.name as carrier', 'l.is_default', 'l.accepted_at'])
            ->map(fn (object $r): array => ['seller' => (string) $r->seller, 'carrier' => (string) $r->carrier, 'is_default' => (bool) $r->is_default, 'accepted_at' => (string) $r->accepted_at])
            ->values()->all();
    }
}
