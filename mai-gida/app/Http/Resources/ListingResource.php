<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * One Explore card (MG-R3.3): integer kobo on the wire plus honest Naira display strings.
 * The all-in Year-1 total is always shown — mandatory fees are never hidden.
 *
 * @mixin Listing
 */
final class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'source' => $this->source->value,
            'verification_status' => $this->verification_status->value,
            'status' => $this->status->value,
            'state' => $this->state,
            'city' => $this->city,
            'neighborhood' => $this->neighborhood,
            'street_address' => $this->street_address,
            'unit_label' => $this->unit_label,
            'bedrooms' => $this->bedrooms,
            'rent_minor' => $this->rent_minor,
            'agency_fee_minor' => $this->agency_fee_minor,
            'legal_fee_minor' => $this->legal_fee_minor,
            'caution_minor' => $this->caution_minor,
            'total_year_one_minor' => $this->total_year_one_minor,
            'rent_display' => NairaFormatter::format(Money::kobo($this->rent_minor)),
            'agency_fee_display' => NairaFormatter::format(Money::kobo($this->agency_fee_minor)),
            'legal_fee_display' => NairaFormatter::format(Money::kobo($this->legal_fee_minor)),
            'caution_display' => NairaFormatter::format(Money::kobo($this->caution_minor)),
            'total_year_one_display' => NairaFormatter::format(Money::kobo($this->total_year_one_minor)),
            'photos' => $this->photos_json ?? [],
            'source_name' => $this->source_name,
            'source_url' => $this->source_url,
        ];
    }
}
