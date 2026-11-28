<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The domain letting that links to a package `Deal`/`Warden` draft (design §3B). Its tenancy period and
 * `property_fingerprint` are what the double-letting guard reasons about.
 *
 * @property string $ref
 * @property string $property_fingerprint
 */
final class Letting extends Model
{
    protected $table = 'lettings';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tenancy_start_date' => 'date',
            'tenancy_end_date' => 'date',
            'keys_ready_at' => 'datetime',
            'codes_revealed_at' => 'datetime',
        ];
    }
}
