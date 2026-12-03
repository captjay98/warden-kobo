<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Actions;

use DomainException;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Parties\Grants;

/**
 * Give or take away the unscoped resolver desk for a member of the actor's own workspace, and log it to wk_party_log.
 * Requested by the owner (3 Dec 2026); see docs/ops-grant-route.md. Idempotent: a repeat writes nothing. Never on yourself, never on a non-member, never across workspaces.
 */
final class ResolverGrants
{
    private const ROLE = 'resolver';

    /** @return bool true when something changed @throws DomainException */
    public static function permit(OpsContext $c, int $userId): bool
    {
        $target = self::member($c, $userId);

        return DB::transaction(function () use ($c, $target): bool {
            // Log only when this call inserted the row, so two concurrent permits leave one log row, not two.
            if (! (new Grants())->grant($target, self::ROLE, null, $c->user->id)) {
                return false;
            }
            self::log($c, $target, 'grant');

            return true;
        });
    }

    /** @return bool true when something changed @throws DomainException */
    public static function withdraw(OpsContext $c, int $grantId): bool
    {
        $row = DB::table('wk_grants')->where('id', $grantId)->where('workspace_id', $c->workspaceId)->where('role', self::ROLE)->first();
        if ($row === null) {
            throw new DomainException(__('wk::ops.people.missing_access', self::label()));
        }
        if ((int) $row->user_id === (int) $c->user->id) {
            throw new DomainException(__('wk::ops.people.self_withdraw'));
        }
        $target = self::member($c, (int) $row->user_id);

        return DB::transaction(function () use ($c, $target): bool {
            if (! (new Grants())->revoke($target, self::ROLE)) {
                return false;
            }
            self::log($c, $target, 'revoke');

            return true;
        });
    }

    /** @return array{role: string} */
    private static function label(): array
    {
        return ['role' => app(OpsRegistry::class)->profile()->roleLabel(self::ROLE)];
    }

    private static function member(OpsContext $c, int $userId): WkUser
    {
        $user = WkUser::query()->where('id', $userId)->where('workspace_id', $c->workspaceId)->first();
        if (! $user instanceof WkUser || $user->kind !== 'member') {
            throw new DomainException(__('wk::ops.people.members_only', self::label()));
        }

        return $user;
    }

    private static function log(OpsContext $c, WkUser $target, string $action): void
    {
        DB::table('wk_party_log')->insert([
            'workspace_id' => $c->workspaceId, 'draft_id' => null, 'role' => self::ROLE, 'user_id' => $target->id,
            'action' => $action, 'actor_user_id' => $c->user->id, 'at' => $c->clock->now()->toIso8601String(),
        ]);
    }
}
