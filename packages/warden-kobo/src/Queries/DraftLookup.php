<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Warden\Draft;

/** Read-only: one draft of a workspace by its ref, as the immutable Draft snapshot. Null for an unknown or foreign ref. */
final class DraftLookup
{
    /** With a member given, only a draft that member proposed is found (R29.2); anyone else's ref is null, like an unknown one. */
    public static function byRef(int $workspaceId, string $ref, ?WkUser $member = null): ?Draft
    {
        $query = DB::table('warden_drafts')->where('workspace_id', $workspaceId)->where('ref', $ref);
        if ($member !== null) {
            VisibleDeals::asProposer($query, $member, 'warden_drafts.id');
        }
        $row = $query->first();

        return $row === null ? null : new Draft(
            (int) $row->id, (int) $row->workspace_id, (string) $row->token,
            json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR), (string) $row->payload_hash,
            (string) $row->proposer_ref, CarbonImmutable::parse($row->expires_at)->utc(), $row->ref, (string) $row->origin, $row->origin_label,
        );
    }
}
