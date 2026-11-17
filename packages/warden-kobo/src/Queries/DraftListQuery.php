<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Parties\VisibleDeals;

/** Read-only: the newest drafts of one workspace with their state, for the list tools. No tokens and no links. */
final class DraftListQuery
{
    /** @return list<array{ref: string, payload: array<string, mixed>, hash: string, state: string, origin: string}> */
    public static function forWorkspace(int $workspaceId, int $limit = 20, ?WkUser $member = null): array
    {
        $query = DB::table('warden_drafts as d')
            ->leftJoin('escrow_deals as e', 'e.draft_id', '=', 'd.id')
            ->where('d.workspace_id', $workspaceId);
        if ($member !== null) {
            VisibleDeals::asProposer($query, $member, 'd.id');
        }
        $rows = $query->orderByDesc('d.id')->limit($limit)
            ->get(['d.ref', 'd.payload', 'd.payload_hash', 'd.cancelled_at', 'd.origin', 'e.state']);
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'ref' => (string) $r->ref,
                'payload' => json_decode((string) $r->payload, true, 512, JSON_THROW_ON_ERROR),
                'hash' => (string) $r->payload_hash,
                'state' => $r->state !== null ? (string) $r->state : ($r->cancelled_at !== null ? 'cancelled' : 'drafted'),
                'origin' => (string) $r->origin,
            ];
        }

        return $out;
    }
}
