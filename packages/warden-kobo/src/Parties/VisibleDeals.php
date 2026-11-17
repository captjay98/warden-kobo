<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;

/**
 * The one definition of "a draft or deal this member may see" (R22.3, design 20.4): the member holds a party row on it, or a
 * grant that matches its locations, or (resolver) it has become a deal. The Eloquent PartyScope and raw queries both use it.
 */
final class VisibleDeals
{
    /**
     * @param  string  $draftIdExpr  SQL for the draft id of the row, e.g. `d.id` or `escrow_deals.draft_id`
     * @return array{0: string, 1: list<int>} SQL condition and its bindings
     */
    public static function fragment(WkUser $user, string $draftIdExpr): array
    {
        $sql = "(EXISTS (SELECT 1 FROM deal_parties vp WHERE vp.draft_id = {$draftIdExpr} AND vp.user_id = ?)"
            ." OR EXISTS (SELECT 1 FROM wk_grants vg JOIN warden_drafts vd ON vd.id = {$draftIdExpr} AND vd.workspace_id = vg.workspace_id"
            .' WHERE vg.user_id = ? AND ('
            ."(vg.role = 'origin' AND vg.scope_ref = vd.payload->'locations'->>'origin')"
            ." OR (vg.role = 'destination' AND vg.scope_ref = vd.payload->'locations'->>'destination')"
            ." OR (vg.role = 'resolver' AND vg.scope_ref IS NULL AND EXISTS (SELECT 1 FROM escrow_deals vde WHERE vde.draft_id = vd.id))"
            .')))';

        return [$sql, [$user->id, $user->id]];
    }

    /**
     * Restrict a query to what this member may see. A member only; judge and owner users see their whole workspace.
     *
     * @template T of Builder|EloquentBuilder
     *
     * @param  T  $query
     * @return T
     */
    public static function constrain(Builder|EloquentBuilder $query, ?WkUser $user, string $draftIdExpr): Builder|EloquentBuilder
    {
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->kind !== 'member') {
            return $query;
        }
        [$sql, $bindings] = self::fragment($user, $draftIdExpr);

        return $query->whereRaw($sql, $bindings);
    }

    /**
     * Restrict a query to the drafts and deals this member proposed (R29.2, design 20.12): the narrower rule an AI token gets.
     * A member only; any other user is given the whole workspace by the caller, as with `constrain`.
     *
     * @template T of Builder|EloquentBuilder
     *
     * @param  T  $query
     * @return T
     */
    public static function asProposer(Builder|EloquentBuilder $query, ?WkUser $user, string $draftIdExpr): Builder|EloquentBuilder
    {
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->kind !== 'member') {
            return $query;
        }

        return $query->whereRaw("EXISTS (SELECT 1 FROM deal_parties pp WHERE pp.draft_id = {$draftIdExpr} AND pp.role = 'proposer' AND pp.user_id = ?)", [$user->id]);
    }

    /**
     * Ids of the deals this user may see whose deadline has passed on `$clock`, oldest first (R27.1, R27.6).
     *
     * @return list<int>
     */
    public static function dueIds(WkUser $user, Clock $clock, int $limit = 50): array
    {
        $query = DB::table('escrow_deals')->where('workspace_id', (int) $user->workspace_id)->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $clock->now()->toIso8601String());
        self::constrain($query, $user, 'escrow_deals.draft_id');

        return $query->orderBy('escrow_deals.id')->limit($limit)->pluck('escrow_deals.id')->map(fn ($id): int => (int) $id)->all();
    }
}
