<?php

declare(strict_types=1);

// InputRun deal terms. Money is integer kobo. The platform takes no fee (R15, design 11).
return [
    'fee_bps' => 0,

    // A rejected load's return haulage is taken from the item hold, as in the other app (R14.5 applies the same engine).
    'return_fee' => 'carrier_fee',

    // The reference order (design 19.7): 10 bags at ₦18,200 = ₦182,000, plus ₦5,000 delivery.
    'sample' => ['item_minor' => 18_200_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => 0],
];
