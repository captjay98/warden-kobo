<?php

declare(strict_types=1);

// MaiGida letting terms (MG-R1, MG-R2, MG-R8). Money is integer kobo.
return [
    // Platform fee in basis points (0 in sandbox demo; configurable).
    'fee_bps' => 0,

    // Reject at key handover uses Row 18 (reject_no_return): 100% refund, 0 to agent.
    'return_fee' => 'zero',

    // Reference Barnawa GRA 2-bed letting: ₦1,200,000 rent + ₦120,000 (10%) agency fee = ₦1,320,000 hold.
    'sample' => [
        'item_minor' => 120_000_000,
        'carrier_fee_minor' => 12_000_000,
        'fee_bps' => 0,
    ],

    // DealWindows v2 defaults (hours) for annual rent handover.
    'windows_hours' => [
        'dispatch' => 72,
        'transit' => 72,
        'pickup' => 48,
        'return' => 72,
        'collection' => 48,
    ],

    // Realism R-07: rent windows count from the tenancy start (a date in this time zone), not from payment.
    // The landlord marks the flat ready by start + dispatch_days_after_start; the tenant tests the keys within
    // pickup_days of keys ready, never ending before start + pickup_days; reminders go at these percentages of each
    // window; the tenant may extend the pickup window once by extend_hours.
    'rent_windows' => [
        'timezone' => 'Africa/Lagos',
        'dispatch_days_after_start' => 7,
        'pickup_days' => 5,
        'reminder_percents' => [50, 80, 95],
        'extend_hours' => 48,
        // Fix 10: a tenant who has not looked at the letting at all since the keys were ready gets this window
        // extended once, at the last reminder point, by this many hours. `silent_extend_max` 0 switches it off. It is
        // separate from the tenant's own `extend_hours`: the two add up (72 + 48) and each is used at most once.
        'silent_extend_hours' => 72,
        'silent_extend_max' => 1,
    ],
];
