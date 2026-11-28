<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
use App\Services\Agents\CarrierKinds;
use App\Services\Payments\VirtualAccountService;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;

/**
 * The one short label a My lettings row shows for the person looking at it: what THEY do next, or who they wait for.
 * Every label is 24 characters or fewer so it fits a 390 px row chip. It reads only the letting's own state and the transfer state, so it can never carry a code or a hash.
 */
final class LettingNextAction
{
    public function __construct(private readonly VirtualAccountService $accounts) {}

    public function for(?WkUser $viewer, Letting $letting, ?string $dealState): ?string
    {
        return $viewer === null ? null : $this->resolve($this->roleOf($viewer, $letting), $letting, $dealState)[0];
    }

    /** What kind of card the Today board shows for this viewer (null when nothing is theirs to do). */
    public function kind(WkUser $viewer, Letting $letting, ?string $dealState): ?string
    {
        return $this->resolve($this->roleOf($viewer, $letting), $letting, $dealState)[1];
    }

    /** The viewer's part on this letting: tenant, landlord, agent, or resolver (anyone else who may read it). */
    public function roleOf(WkUser $viewer, Letting $letting): string
    {
        $id = (int) $viewer->id;

        return match (true) {
            $id === (int) $letting->tenant_user_id => 'tenant',
            $id === (int) $letting->landlord_user_id => 'landlord',
            $letting->agent_user_id !== null && $id === (int) $letting->agent_user_id => 'agent',
            default => 'resolver',
        };
    }

    /** What the caller is on this letting, for display: roleOf() with the landlord's caretaker told apart from an agent. */
    public function displayRoleOf(WkUser $viewer, Letting $letting): string
    {
        $role = $this->roleOf($viewer, $letting);

        return $role === 'agent' && app(CarrierKinds::class)->of((int) $letting->landlord_user_id, (int) $viewer->id) === CarrierKinds::CARETAKER ? 'caretaker' : $role;
    }

    /** @return array{0: string|null, 1: string|null} the row label and the Today kind */
    private function resolve(string $role, Letting $letting, ?string $dealState): array
    {
        return match ($dealState) {
            null => $this->beforePayment($role, $letting),
            'funded' => match ($role) {
                'landlord' => ['Mark keys ready', 'mark_keys_ready'],
                'agent' => ['Waiting for the landlord', null],
                'tenant' => ['Landlord marks it ready', null],
                default => [null, null],
            },
            'dispatched' => match ($role) {
                'agent' => ['Hand over keys', 'mark_keys_ready'],
                'tenant' => ['Waiting for the keys', null],
                'landlord' => ['Keys being handed over', null],
                default => [null, null],
            },
            'arrived' => match ($role) {
                'tenant' => ['Test the keys', 'test_keys'],
                'agent' => ['Enter the tenant\'s code', 'enter_code'],
                'landlord' => ['Tenant is testing keys', null],
                default => [null, null],
            },
            'disputed_pending_resolution' => $role === 'resolver' ? ['Resolve the dispute', 'resolve_dispute'] : ['Waiting for the resolver', null],
            'resolved' => ['Resolved', null],
            default => ['Done', null],
        };
    }

    /** @return array{0: string|null, 1: string|null} */
    private function beforePayment(string $role, Letting $letting): array
    {
        $locked = DB::table('landlord_approvals')->where('letting_id', $letting->id)->exists();
        $transfer = $this->accounts->transferStatus($letting)['state'];

        return match ($role) {
            'tenant' => match (true) {
                $transfer === 'refund_due' => ['Money coming back', null],
                $transfer === 'partial' => ['Send rest by transfer', 'pay_rest'],
                $transfer === 'underpaid' => ['Part payment returning', null],
                ! $locked => ['Landlord to lock', null],
                default => ['Pay by transfer', 'pay_rest'],
            },
            'landlord' => $locked ? ['Tenant to pay', null] : ['Lock bank', 'lock_bank'],
            'agent' => [$locked ? 'Tenant to pay' : 'Landlord to lock', null],
            default => [null, null],
        };
    }
}
