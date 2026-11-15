<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\DealState;

/** Per-judge limits (R16.11). Config values the judge cannot change. */
final class JudgeLimits
{
    /** Live means any state that is not terminal. */
    public static function liveDeals(int $workspaceId): int
    {
        $terminal = array_map(fn (DealState $s): string => $s->value, array_filter(DealState::cases(), fn (DealState $s): bool => $s->isTerminal()));

        return DB::table('escrow_deals')->where('workspace_id', $workspaceId)->whereNotIn('state', $terminal)->count();
    }

    public static function canCreateDeal(int $workspaceId): bool
    {
        return self::liveDeals($workspaceId) < (int) config('warden-kobo.judge.max_live_deals', 3);
    }
}
