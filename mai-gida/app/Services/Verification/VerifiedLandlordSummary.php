<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Models\Listing;
use App\Models\PropertyVerification;
use App\Services\Lettings\PropertyDoubleLettingGuard;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;

/**
 * Who stands behind a flat, for the invite a guest opens (screen 08): the landlord's display name, the verified meter with
 * all but its last four digits hidden, and how many tenants already hold a letting on that meter. Null when the landlord has
 * no verified meter proof, so an invite never claims a verification that did not happen.
 */
final class VerifiedLandlordSummary
{
    /** @return array{landlord_name: string, meter_masked: string, other_tenants: int, role: string|null}|null */
    public function for(int $workspaceId, int $landlordId, ?int $proofId = null, ?string $role = null): ?array
    {
        $proof = PropertyVerification::query()
            ->where('workspace_id', $workspaceId)->where('user_id', $landlordId)->where('status', 'verified')
            ->whereNotNull('meter_number')
            ->when($proofId !== null, fn ($q) => $q->where('id', $proofId))
            ->orderByDesc('id')->first();
        $name = WkUser::query()->whereKey($landlordId)->value('name');
        if ($proof === null || $name === null) {
            return null;
        }

        $meter = (string) $proof->meter_number;
        $tenants = DB::table('lettings')
            ->join('escrow_deals', 'escrow_deals.id', '=', 'lettings.deal_id')
            ->where('lettings.workspace_id', $workspaceId)
            ->where('lettings.property_fingerprint', (string) $proof->property_fingerprint)
            ->whereIn('escrow_deals.state', PropertyDoubleLettingGuard::ACTIVE_STATES)
            ->distinct()->count('lettings.tenant_user_id');

        return [
            'landlord_name' => (string) $name,
            // shortcut: the meter is always masked to its last four digits; unmask only if policy ever allows the full number.
            'meter_masked' => str_repeat('•', max(0, strlen($meter) - 4)).substr($meter, -4),
            'other_tenants' => $tenants,
            // Who listed the flat (landlord | agent | caretaker); null when nobody listed one (a pasted invite).
            'role' => $role,
        ];
    }

    /**
     * Who listed the flat, from its own rows: the owner when no carrier is named, else the carrier. A carrier on a fee is an
     * agent; one on no fee is the caretaker (the ₦0-fee carrier the landlord links, see VirtualAccountService R-09).
     * shortcut: the data has no stored carrier kind, so the fee decides; add a column if a fee-charging caretaker ever exists.
     */
    public function listerRole(Listing $listing): string
    {
        return match (true) {
            $listing->agent_user_id === null => 'landlord',
            (int) $listing->agency_fee_minor > 0 => 'agent',
            default => 'caretaker',
        };
    }
}
