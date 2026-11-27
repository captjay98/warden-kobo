<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money that arrived at a letting's account and cannot fund the hold: someone sends it back (R-06). */
final class RefundTask extends Model
{
    protected $table = 'refund_tasks';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
