<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One dedicated NIP virtual account per letting (design §3B, MG-R6). `provider_event_id` is unique:
 * webhook idempotency is the atomic claim of that column, so a duplicate `charge.success` can never
 * credit the hold twice.
 *
 * @property string $provider_ref
 */
final class VirtualAccount extends Model
{
    protected $table = 'virtual_accounts';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expected_minor' => 'integer',
            'funded_at' => 'datetime',
        ];
    }

    public function letting(): BelongsTo
    {
        return $this->belongsTo(Letting::class);
    }
}
