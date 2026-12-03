<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\DealState;
use WardenKobo\Money\NairaFormatter;

/** The escrow list of one workspace: search by ref (prefix) and filter by DealState. */
final class EscrowSearch
{
    public const LIMIT = 100;

    /** @return list<array{ref: string, state: string, held: string, deadline_at: ?string, created_at: string}> */
    public static function run(int $workspaceId, ?string $q, ?string $state): array
    {
        $query = DB::table('escrow_deals as d')->join('warden_drafts as dr', 'dr.id', '=', 'd.draft_id')
            ->leftJoin('kobo_holds as h', 'h.deal_id', '=', 'd.id')
            ->where('d.workspace_id', $workspaceId)->whereNotNull('dr.ref');
        $q = $q === null ? '' : trim($q);
        if ($q !== '') {
            $query->where('dr.ref', 'ilike', str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%');
        }
        $enum = $state === null || $state === '' ? null : DealState::tryFrom($state);
        if ($enum !== null) {
            $query->where('d.state', $enum->value);
        }

        return $query->orderBy('d.id', 'desc')->limit(self::LIMIT)
            ->get(['dr.ref', 'd.state', 'h.placed_minor', 'h.remaining_minor', 'd.deadline_at', 'd.created_at'])
            ->map(fn (object $r): array => [
                'ref' => (string) $r->ref, 'state' => (string) $r->state,
                'held' => $r->remaining_minor === null ? '' : NairaFormatter::forRole((int) $r->remaining_minor),
                'deadline_at' => $r->deadline_at === null ? null : (string) $r->deadline_at, 'created_at' => (string) $r->created_at,
            ])->values()->all();
    }
}
