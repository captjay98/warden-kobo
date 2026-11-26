<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The Year-2 direct renewal reminder (design §3B, MG-R7.5): due 30 days before the tenancy ends, at
 * the rent only — the agent's fee is ₦0 because nobody re-lets the flat.
 */
final class RenewalReminder extends Model
{
    protected $table = 'renewal_reminders';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'remind_on_date' => 'date',
            'renewal_rent_minor' => 'integer',
        ];
    }
}
