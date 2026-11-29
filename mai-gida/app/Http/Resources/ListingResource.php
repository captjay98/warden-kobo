<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Listing;
use App\Services\Listings\ListingPhotos;
use App\Services\Verification\VerifiedLandlordSummary;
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
        $single = $this->owner_user_id !== null && ($request->isMethod('POST') || $request->route('id') !== null);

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
            // The same figure under the name the web cards use: rent plus every mandatory fee.
            'all_in_minor' => $this->total_year_one_minor,
            'all_in_display' => NairaFormatter::format(Money::kobo($this->total_year_one_minor)),
            'photos' => $photos = app(ListingPhotos::class)->for((int) $this->id),
            'photo_count' => count($photos),
            'source_name' => $this->source_name,
            'source_url' => $this->source_url,
            // Who verified the flat (screen 08). Single-listing reads only: the feed does not run this per card.
            'verified' => $single
                ? app(VerifiedLandlordSummary::class)->for((int) $this->workspace_id, (int) $this->owner_user_id, $this->property_verification_id === null ? null : (int) $this->property_verification_id, app(VerifiedLandlordSummary::class)->listerRole($this->resource))
                : null,
            // Who listed the flat, apart from the landlord who owns it (the flat detail names both).
        ] + $this->lister();
    }

    /**
     * Who listed the flat and who owns it, on every card. An external feed listing has no owner: its source is the lister
     * and there is no landlord to link.
     *
     * @return array{listed_by: array{name: string, role: string}, landlord: array{name: string, linked: bool}|null}
     */
    private function lister(): array
    {
        // shortcut: two small queries per owned card; batch them if the feed ever returns hundreds of cards a page.
        return app(VerifiedLandlordSummary::class)->listedBy($this->resource)
            ?? ['listed_by' => ['name' => (string) ($this->source_name ?? 'External listing'), 'role' => 'external'], 'landlord' => null];
    }
}
