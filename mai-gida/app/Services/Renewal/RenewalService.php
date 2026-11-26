<?php

declare(strict_types=1);

namespace App\Services\Renewal;

use App\Models\Letting;
use App\Models\RenewalReminder;
use Carbon\CarbonImmutable;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * MG-R7.5: the Year-2 renewal is **direct** — 30 days before the tenancy ends, at the same rent, with
 * a ₦0 agent fee (nobody re-lets the flat, so no agency fee is ever charged on a renewal).
 */
final class RenewalService
{
    /** The reminder lands 30 days before the tenancy ends. */
    public const LEAD_DAYS = 30;

    public function schedule(Letting $letting): RenewalReminder
    {
        $existing = RenewalReminder::query()->where('letting_id', $letting->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        return RenewalReminder::query()->create([
            'workspace_id' => $letting->workspace_id,
            'letting_id' => $letting->id,
            'tenant_user_id' => $letting->tenant_user_id,
            'landlord_user_id' => $letting->landlord_user_id,
            'remind_on_date' => $this->remindOn($letting),
            'renewal_rent_minor' => (int) $letting->rent_minor,
            'status' => 'scheduled',
        ]);
    }

    /**
     * What the tenant is offered on renewal, in Naira only (R4.3).
     *
     * @return array{renewal_rent_minor: int, renewal_rent_display: string, agency_fee_minor: int, agency_fee_display: string, remind_on_date: string}
     */
    public function terms(Letting $letting): array
    {
        return [
            'renewal_rent_minor' => (int) $letting->rent_minor,
            'renewal_rent_display' => NairaFormatter::format(Money::kobo((int) $letting->rent_minor)),
            'agency_fee_minor' => 0,
            'agency_fee_display' => NairaFormatter::format(Money::zero()),
            'remind_on_date' => $this->remindOn($letting),
        ];
    }

    public function remindOn(Letting $letting): string
    {
        return CarbonImmutable::parse((string) $letting->tenancy_end_date)->subDays(self::LEAD_DAYS)->toDateString();
    }
}
