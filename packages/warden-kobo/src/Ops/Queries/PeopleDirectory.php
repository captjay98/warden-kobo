<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Users of the workspace (kind, masked phone, verified flag), their grants and payout account last4. Never a full phone or a fingerprint. */
final class PeopleDirectory
{
    /** @return array{users: list<array{id: int, name: string, kind: string, phone: string, verified: bool}>, grants: list<array{id: int, user_id: int, name: string, role: string, scope: string}>, payouts: list<array{name: string, bank: string, last4: string}>, notes: list<string>} */
    public static function build(int $workspaceId): array
    {
        $notes = [];
        $users = DB::table('users')->where('workspace_id', $workspaceId)->orderBy('id')->limit(300)->get(['id', 'name', 'kind', 'phone', 'phone_verified_at'])
            ->map(fn (object $u): array => [
                'id' => (int) $u->id, 'name' => (string) $u->name, 'kind' => (string) $u->kind, 'phone' => self::mask($u->phone), 'verified' => $u->phone_verified_at !== null,
            ])->values()->all();

        $grants = [];
        if (Schema::hasTable('wk_grants')) {
            $grants = DB::table('wk_grants as g')->join('users as u', 'u.id', '=', 'g.user_id')->where('g.workspace_id', $workspaceId)->orderBy('g.id')->limit(300)
                ->get(['g.id', 'g.user_id', 'u.name', 'g.role', 'g.scope_ref'])
                ->map(fn (object $g): array => ['id' => (int) $g->id, 'user_id' => (int) $g->user_id, 'name' => (string) $g->name, 'role' => (string) $g->role, 'scope' => (string) ($g->scope_ref ?? '')])->values()->all();
        } else {
            $notes[] = Kpis::missing('wk_grants');
        }

        $payouts = [];
        if (Schema::hasTable('wk_payout_accounts')) {
            $payouts = DB::table('wk_payout_accounts as p')->join('users as u', 'u.id', '=', 'p.user_id')->where('p.workspace_id', $workspaceId)->orderBy('p.id')->limit(300)
                ->get(['u.name', 'p.bank', 'p.last4'])
                ->map(fn (object $p): array => ['name' => (string) $p->name, 'bank' => (string) $p->bank, 'last4' => (string) $p->last4])->values()->all();
        } else {
            $notes[] = Kpis::missing('wk_payout_accounts');
        }

        return ['users' => $users, 'grants' => $grants, 'payouts' => $payouts, 'notes' => $notes];
    }

    private static function mask(mixed $phone): string
    {
        $phone = (string) $phone;

        return $phone === '' ? '' : '••••'.substr($phone, -4);
    }
}
