<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;

/**
 * Open-draft cap (R20.14, design 19.5): drafts with no approval, not cancelled, expiring after the workspace clock's
 * now, from every origin together. One rule for the app's own screens and the MCP door.
 */
final class DraftLimit
{
    public const DEFAULT_MAX = 10;

    public static function max(): int
    {
        return (int) config('warden-kobo.mcp.max_open_drafts', self::DEFAULT_MAX);
    }

    public static function openCount(int $workspaceId, Clock $clock): int
    {
        return DB::table('warden_drafts as d')
            ->where('d.workspace_id', $workspaceId)
            ->whereNull('d.cancelled_at')
            ->where('d.expires_at', '>', $clock->now()->toIso8601String())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('warden_approvals as a')->whereColumn('a.draft_id', 'd.id'))
            ->count();
    }

    /** @throws DraftLimitException when the workspace is at the cap */
    public static function assertRoom(int $workspaceId, Clock $clock, ?int $max = null): void
    {
        // The live workspace holds many members; the cap there is per member (MemberLimits, R26.6).
        if (DB::table('workspaces')->where('id', $workspaceId)->value('kind') === 'live') {
            return;
        }
        $max ??= self::max();
        if (self::openCount($workspaceId, $clock) >= $max) {
            throw new DraftLimitException("this workspace already has {$max} open drafts");
        }
    }
}
