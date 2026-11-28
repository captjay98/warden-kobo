<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MemberSetting;
use App\Services\Agents\CarrierKinds;
use App\Models\PropertyVerification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Services\Banks\BankDirectory;
use WardenKobo\Auth\WkUser;

/**
 * A member's own account view over /api/v1 (MG-R10.1). Never the password, never a token,
 * never the OTP — those exist exactly once, in the response that issues them.
 *
 * @mixin WkUser
 */
final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'phone' => (string) $this->phone,
            'phone_verified' => $this->phone_verified_at !== null,
            'kind' => (string) $this->kind,
            'workspace_id' => (int) $this->workspace_id,
            // Settings (mock 20): the member's own masked payout account and verified meter, or null.
            'payout_label' => app(BankDirectory::class)->maskedLabel((int) $this->id),
            'meter_label' => $this->meterLabel(),
            // Settings (mock 20): the Year-2 renewal alert and the handover haptics toggles (default on).
            'settings' => MemberSetting::forUser((int) $this->id),
            // The caller's own accepted carrier links (what each landlord made them), so the app can hide fee chips for a caretaker.
            'carrier_links' => app(CarrierKinds::class)->linksOf((int) $this->id),
        ];
    }

    private function meterLabel(): ?string
    {
        $meter = PropertyVerification::query()
            ->where('user_id', $this->id)->where('proof_type', 'prepaid_meter')->where('status', 'verified')
            ->latest('id')->first(['disco', 'meter_number']);

        return $meter === null ? null : trim($meter->disco.' '.$meter->meter_number);
    }
}
