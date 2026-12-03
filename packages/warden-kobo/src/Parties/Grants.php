<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * Roles that are not named per deal (R22.5): origin and destination scoped to a location ref, resolver unscoped, seller
 * scoped to a catalog supplier. The owner's artisan commands call this. The one web door is the resolver-only desk action in the ops panel (docs/ops-grant-route.md).
 */
final class Grants
{
    public const ROLES = ['origin', 'destination', 'resolver', 'seller'];

    /**
     * True when this call inserted the row, false when the grant already existed.
     *
     * @throws InvalidArgumentException
     */
    public function grant(WkUser $user, string $role, ?string $scopeRef = null, ?int $createdBy = null): bool
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('A grant is for origin, destination, resolver or seller.');
        }
        $scopeRef = $scopeRef === null || trim($scopeRef) === '' ? null : trim($scopeRef);
        if ($role === 'resolver' && $scopeRef !== null) {
            throw new InvalidArgumentException('The resolver grant is not scoped.');
        }
        if ($role !== 'resolver' && $scopeRef === null) {
            throw new InvalidArgumentException("A {$role} grant needs a scope.");
        }
        if ($user->kind !== 'member') {
            throw new InvalidArgumentException('Only a member account can hold a grant.');
        }
        return DB::table('wk_grants')->insertOrIgnore([
            'workspace_id' => $user->workspace_id, 'user_id' => $user->id, 'role' => $role, 'scope_ref' => $scopeRef, 'created_by' => $createdBy,
            'created_at' => Clocks::forWorkspace((int) $user->workspace_id)->now()->toIso8601String(),
        ]) > 0;
    }

    /** Remove a member's unscoped grant of a role. True when a row was removed. A grant row that exists is active, so revoking deletes it. */
    public function revoke(WkUser $user, string $role): bool
    {
        return DB::table('wk_grants')->where('workspace_id', $user->workspace_id)->where('user_id', $user->id)->where('role', $role)->whereNull('scope_ref')->delete() > 0;
    }

    /** @return list<object{role: string, scope_ref: ?string}> */
    public function forUser(int $userId): array
    {
        return DB::table('wk_grants')->where('user_id', $userId)->orderBy('id')->get(['role', 'scope_ref'])->all();
    }

    /** The member holding a scoped grant, for example the seller of a catalog supplier. Null when nobody does. */
    public function holderOf(string $role, string $scopeRef, int $workspaceId): ?int
    {
        $id = DB::table('wk_grants')->where('workspace_id', $workspaceId)->where('role', $role)->where('scope_ref', $scopeRef)->orderBy('id')->value('user_id');

        return $id === null ? null : (int) $id;
    }
}
