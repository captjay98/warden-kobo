<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Letting;
use App\Services\Lettings\LettingLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use WardenKobo\Auth\WkUser;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * One letting over /api/v1 (design §8): integer kobo on the wire plus honest Naira display
 * strings, and the escrow state word the Holds screen shows. Never a code, hash or token.
 *
 * @mixin Letting
 */
final class LettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ref' => $this->ref,
            'state' => $this->state,
            'deal_state' => app(LettingLookup::class)->dealState($this->resource),
            'listing_id' => (int) $this->listing_id,
            'tenant_user_id' => (int) $this->tenant_user_id,
            'landlord_user_id' => (int) $this->landlord_user_id,
            'agent_user_id' => $this->agent_user_id === null ? null : (int) $this->agent_user_id,
            // Display names of the two principals: this resource is only served to the letting's own parties.
            'tenant_name' => WkUser::query()->whereKey((int) $this->tenant_user_id)->value('name'),
            'landlord_name' => WkUser::query()->whereKey((int) $this->landlord_user_id)->value('name'),
            'rent_minor' => (int) $this->rent_minor,
            'agency_fee_minor' => (int) $this->agency_fee_minor,
            'legal_fee_minor' => (int) $this->legal_fee_minor,
            'caution_minor' => (int) $this->caution_minor,
            'total_hold_minor' => (int) $this->total_hold_minor,
            'rent_display' => NairaFormatter::format(Money::kobo((int) $this->rent_minor)),
            'agency_fee_display' => NairaFormatter::format(Money::kobo((int) $this->agency_fee_minor)),
            'legal_fee_display' => NairaFormatter::format(Money::kobo((int) $this->legal_fee_minor)),
            'caution_display' => NairaFormatter::format(Money::kobo((int) $this->caution_minor)),
            'total_hold_display' => NairaFormatter::format(Money::kobo((int) $this->total_hold_minor)),
            'tenancy_start_date' => $this->tenancy_start_date?->toDateString(),
            'tenancy_end_date' => $this->tenancy_end_date?->toDateString(),
            'keys_ready_at' => $this->keys_ready_at?->toISOString(),
            'receipt_ready' => $this->receipt_pdf_key !== null,
        ];
    }
}
