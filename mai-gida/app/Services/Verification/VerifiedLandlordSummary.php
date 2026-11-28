<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Models\Listing;
use App\Services\Agents\CarrierKinds;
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
     * Who listed the flat: the owner when no carrier is named, else the carrier, as the landlord invited them (agent or
     * caretaker, stored with the invite, never guessed from the fee).
     */
    public function listerRole(Listing $listing): string
    {
        return $listing->agent_user_id === null
            ? 'landlord'
            : app(CarrierKinds::class)->of((int) $listing->owner_user_id, (int) $listing->agent_user_id);
    }

    /**
     * Who listed the flat and who owns it, for the flat detail: `listed_by` is the lister's own name and role, `landlord` the
     * owner's name and whether they have linked the lister (always true for the owner's own listing). Null for an unowned
     * (external) listing.
     *
     * @return array{listed_by: array{name: string, role: string}, landlord: array{name: string, linked: bool}}|null
     */
    public function listedBy(Listing $listing): ?array
    {
        if ($listing->owner_user_id === null) {
            return null;
        }
        $names = WkUser::query()->whereIn('id', array_filter([(int) $listing->owner_user_id, $listing->agent_user_id === null ? null : (int) $listing->agent_user_id]))
            ->pluck('name', 'id');
        $owner = (string) ($names[(int) $listing->owner_user_id] ?? '');
        $lister = $listing->agent_user_id === null ? $owner : (string) ($names[(int) $listing->agent_user_id] ?? '');

        return [
            'listed_by' => ['name' => $lister, 'role' => $this->listerRole($listing)],
            // shortcut: a link is never removed today, so a carrier on the listing is linked; check CarrierLinks::isLinked if unlinking ships.
            'landlord' => ['name' => $owner, 'linked' => true],
        ];
    }
}
