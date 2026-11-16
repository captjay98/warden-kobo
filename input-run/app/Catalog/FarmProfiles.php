<?php

declare(strict_types=1);

namespace App\Catalog;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Parties\Grants;

/**
 * The farm profile: a member's own in the live workspace, or the one a judge's sandbox is seeded with. The limit and the farm
 * gate come from here, and nobody but the farmer's own sign-up writes it (R15).
 */
final class FarmProfiles
{
    /** The profile that applies to this person in this workspace: a member's own, else the sandbox's. */
    public static function current(int $workspaceId, ?WkUser $member): ?object
    {
        if ($member !== null && $member->kind === 'member') {
            return DB::table('farm_profiles')->where('user_id', $member->id)->first();
        }

        return DB::table('farm_profiles')->where('workspace_id', $workspaceId)->whereNull('user_id')->first();
    }

    /** Sign-up: the farm profile and the `destination` grant for its farm gate (design 20.1). Safe to call twice. */
    public static function createFor(WkUser $user): void
    {
        $now = Clocks::base()->now()->toIso8601String();
        $gate = "farmgate:u{$user->id}";
        DB::table('farm_profiles')->insertOrIgnore([
            'workspace_id' => $user->workspace_id, 'user_id' => $user->id, 'farm_name' => mb_substr($user->name, 0, 60)."'s farm",
            'limit_minor' => (int) config('inputrun.default_limit_minor'), 'farm_gate_ref' => $gate, 'created_at' => $now, 'updated_at' => $now,
        ]);
        app(Grants::class)->grant($user, 'destination', $gate);
    }
}
