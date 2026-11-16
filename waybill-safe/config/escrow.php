<?php

declare(strict_types=1);

// WaybillSafe deal terms (R14.5, R14.6). Money is integer kobo.
return [
    // Platform fee: 1.5% of the item price, paid out of the seller's share (R4.8, R14.6).
    'fee_bps' => 150,

    // The return haulage fee on a rejected parcel equals the carrier fee and comes out of the item hold (R14.5).
    'return_fee' => 'carrier_fee',

    // The reference deal (design 19.7): item 150,000 + carrier 5,000.
    'sample' => ['item_minor' => 15_000_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => 150],
];
