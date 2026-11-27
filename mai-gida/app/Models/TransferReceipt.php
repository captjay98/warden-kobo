<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One bank transfer that landed on a letting's virtual account (R-06). Idempotent on `provider_event_id`. */
final class TransferReceipt extends Model
{
    protected $table = 'transfer_receipts';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
