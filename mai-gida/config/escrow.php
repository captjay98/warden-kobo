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
];
