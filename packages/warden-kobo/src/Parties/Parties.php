<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use RuntimeException;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Warden\Draft;

/**
 * Who holds which per-deal role of a draft (R22.1, R22.6-R22.8, design 20.4). A draft and its deal share one list.
 * Every change runs under the draft row lock and is logged in the append-only `wk_party_log`.
 */
final class Parties
{
    public const ROLES = ['proposer', 'seller', 'approver', 'buyer', 'carrier'];

    /** Pairs one member may not hold on the same draft (R22.7). */
    private const CONFLICTS = [['seller', 'approver'], ['seller', 'buyer'], ['carrier', 'seller'], ['carrier', 'approver'], ['carrier', 'buyer']];

    /**
     * @throws InvalidArgumentException a role that is not a per-deal role
     * @throws PartyRefusedException
     */
    public function add(Draft $draft, string $role, WkUser $user, ?WkUser $actor = null): void
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException("'{$role}' is not a per-deal role; origin, destination and resolver come from grants.");
        }
        DB::transaction(function () use ($draft, $role, $user, $actor): void {
            $row = DB::table('warden_drafts')->where('id', $draft->id)->lockForUpdate()->first() ?? throw new RuntimeException("draft {$draft->id} not found");
            if ((int) $row->workspace_id !== (int) $user->workspace_id) {
                throw new PartyRefusedException('wrong_workspace');
            }
            if ($row->cancelled_at !== null || DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                throw new PartyRefusedException('draft_closed');
            }
            if (! Gate::forUser($user)->allows('verified-member')) {
                throw new PartyRefusedException('unverified');
            }
            $store = app(PayoutAccountStore::class);
            if (in_array($role, ['seller', 'carrier'], true) && ! $store->has($user->id)) {
                throw new PartyRefusedException('no_payout_account');
            }
            $holders = $this->holders($draft->id);
            if (isset($holders[$role])) {
                throw new PartyRefusedException('role_taken');
            }
            $mine = $this->rolesOf($draft->id, $user->id);
            foreach (self::CONFLICTS as [$a, $b]) {
                if (($role === $a && in_array($b, $mine, true)) || ($role === $b && in_array($a, $mine, true))) {
                    throw new PartyRefusedException('conflict');
                }
            }
            if ($role === 'carrier') {
                if (! isset($holders['seller'])) {
                    throw new PartyRefusedException('seller_first');
                }
                if (! DB::table('wk_carrier_links')->where('seller_user_id', $holders['seller'])->where('carrier_user_id', $user->id)->exists()) {
                    throw new PartyRefusedException('not_a_linked_carrier');
                }
            }
            $now = Clocks::forWorkspace((int) $row->workspace_id)->now()->toIso8601String();
            DB::table('deal_parties')->insert(['workspace_id' => $row->workspace_id, 'draft_id' => $draft->id, 'role' => $role, 'user_id' => $user->id, 'created_at' => $now]);
            $this->log($row->workspace_id, $draft->id, $role, $user->id, 'add', $actor?->id, $now);
        });
    }

    public function remove(Draft $draft, string $role, ?WkUser $actor = null): void
    {
        DB::transaction(function () use ($draft, $role, $actor): void {
            $row = DB::table('warden_drafts')->where('id', $draft->id)->lockForUpdate()->first() ?? throw new RuntimeException("draft {$draft->id} not found");
            if (DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                throw new PartyRefusedException('draft_closed');
            }
            $party = DB::table('deal_parties')->where('draft_id', $draft->id)->where('role', $role)->first();
            if ($party === null) {
                return;
            }
            DB::table('deal_parties')->where('id', $party->id)->delete();
            $this->log($row->workspace_id, $draft->id, $role, (int) $party->user_id, 'remove', $actor?->id, Clocks::forWorkspace((int) $row->workspace_id)->now()->toIso8601String());
        });
    }

    /** @return array<string, int> role => member id */
    public function holders(int $draftId): array
    {
        $out = [];
        foreach (DB::table('deal_parties')->where('draft_id', $draftId)->orderBy('id')->get(['role', 'user_id']) as $row) {
            $out[(string) $row->role] = (int) $row->user_id;
        }

        return $out;
    }

    /** @return list<string> */
    public function rolesOf(int $draftId, int $userId): array
    {
        return DB::table('deal_parties')->where('draft_id', $draftId)->where('user_id', $userId)->orderBy('id')->pluck('role')->map(fn ($r): string => (string) $r)->all();
    }

    private function log(mixed $workspaceId, int $draftId, string $role, int $userId, string $action, ?int $actorId, string $at): void
    {
        DB::table('wk_party_log')->insert([
            'workspace_id' => $workspaceId, 'draft_id' => $draftId, 'role' => $role, 'user_id' => $userId, 'action' => $action, 'actor_user_id' => $actorId, 'at' => $at,
        ]);
    }
}
