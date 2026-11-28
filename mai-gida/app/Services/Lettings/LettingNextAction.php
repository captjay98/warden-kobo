<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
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
        if ($viewer === null) {
            return null;
        }
        $id = (int) $viewer->id;
        $role = match (true) {
            $id === (int) $letting->tenant_user_id => 'tenant',
            $id === (int) $letting->landlord_user_id => 'landlord',
            $letting->agent_user_id !== null && $id === (int) $letting->agent_user_id => 'agent',
            default => 'resolver',
        };

        return match ($dealState) {
            null => $this->beforePayment($role, $letting),
            'funded' => match ($role) {
                'landlord' => 'Mark keys ready',
                'agent' => 'Waiting for the landlord',
                'tenant' => 'Landlord marks it ready',
                default => null,
            },
            'dispatched' => match ($role) {
                'agent' => 'Hand over keys',
                'tenant' => 'Waiting for the keys',
                'landlord' => 'Keys being handed over',
                default => null,
            },
            'arrived' => match ($role) {
                'tenant' => 'Test the keys',
                'agent' => 'Enter the tenant\'s code',
                'landlord' => 'Tenant is testing keys',
                default => null,
            },
            'disputed_pending_resolution' => $role === 'resolver' ? 'Resolve the dispute' : 'Waiting for the resolver',
            'resolved' => 'Resolved',
            default => 'Done',
        };
    }

    private function beforePayment(string $role, Letting $letting): ?string
    {
        $locked = DB::table('landlord_approvals')->where('letting_id', $letting->id)->exists();
        $transfer = $this->accounts->transferStatus($letting)['state'];

        return match ($role) {
            'tenant' => match (true) {
                $transfer === 'refund_due' => 'Money coming back',
                $transfer === 'partial' => 'Send rest by transfer',
                $transfer === 'underpaid' => 'Part payment returning',
                ! $locked => 'Landlord to lock',
                default => 'Pay by transfer',
            },
            'landlord' => $locked ? 'Tenant to pay' : 'Lock bank',
            'agent' => $locked ? 'Tenant to pay' : 'Landlord to lock',
            default => null,
        };
    }
}
