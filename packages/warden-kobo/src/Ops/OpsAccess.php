<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;

/**
 * The gate (design: owner and judge always; a member only with a desk grant). Staff are ordinary members, told apart by
 * grants: reading needs one of `read_roles`, administering one of `admin_roles`. Never a role from the request.
 */
final class OpsAccess
{
    /** True when the user may open the panel. */
    public static function canRead(WkUser $user): bool
    {
        return match ($user->kind) {
            'owner', 'judge' => $user->workspace_id !== null,
            'member' => $user->workspace_id !== null && self::holds($user, (array) config('warden-kobo.ops.read_roles', ['resolver', 'origin', 'destination'])),
            default => false,
        };
    }

    public static function canAdminister(WkUser $user): bool
    {
        return match ($user->kind) {
            'owner', 'judge' => true,
            'member' => self::holds($user, (array) config('warden-kobo.ops.admin_roles', ['resolver'])),
            default => false,
        };
    }

    /** @param  array<int, string>  $roles */
    private static function holds(WkUser $user, array $roles): bool
    {
        return $roles !== [] && DB::table('wk_grants')
            ->where('user_id', $user->id)->where('workspace_id', $user->workspace_id)->whereIn('role', $roles)->exists();
    }
}
