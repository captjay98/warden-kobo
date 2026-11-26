<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One landed property proof (design §3B, MG-R4). `property_fingerprint` is the normalized meter number for
 * Option A, and the SHA-256 of the normalized state|lga|street|unit tuple for Options B and C.
 *
 * @property string $proof_type
 * @property string $property_fingerprint
 * @property string $status
 */
final class PropertyVerification extends Model
{
    protected $table = 'property_verifications';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'verified_at' => 'datetime',
            'gps_lat' => 'float',
            'gps_lng' => 'float',
        ];
    }
}
