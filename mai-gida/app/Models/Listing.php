<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ListingVerificationStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * One flat on the two-tier Explore feed (design §3B `listings`, MG-R3).
 * All monetary columns are integer kobo `*_minor`; arithmetic happens only in `WardenKobo\Kobo\Money`.
 *
 * @property int $id
 * @property int $workspace_id
 * @property int $owner_user_id
 * @property int|null $agent_user_id
 * @property string $source
 * @property string $verification_status
 * @property int|null $property_verification_id
 * @property string|null $property_fingerprint
 * @property string $state
 * @property string $city
 * @property string|null $neighborhood
 * @property string $street_address
 * @property string|null $unit_label
 * @property int|null $bedrooms
 * @property string $title
 * @property int $rent_minor
 * @property int $agency_fee_minor
 * @property int $legal_fee_minor
 * @property int $caution_minor
 * @property int $total_year_one_minor
 * @property string $status
 */
final class Listing extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source' => ListingSource::class,
            'verification_status' => ListingVerificationStatus::class,
            'status' => ListingStatus::class,
            'bedrooms' => 'integer',
            'rent_minor' => 'integer',
            'agency_fee_minor' => 'integer',
            'legal_fee_minor' => 'integer',
            'caution_minor' => 'integer',
            'total_year_one_minor' => 'integer',
            'photos_json' => 'array',
        ];
    }
}
