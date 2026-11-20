<?php

declare(strict_types=1);

// About this demo (the full details moved off the landing page, 20 Nov 2026). Words only.
// :buyer, :vendor, :driver, :origin, :destination and :resolver are role labels from config/roles.php (RoleLabel::inSentence), never typed here.
// Every number is true of this app: item ₦150,000 + driver fee ₦5,000 = ₦155,000; fee 1.5% of the item price = ₦2,250.
return [
    'title' => 'About this demo',
    'sandbox' => 'This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.',
    'return_fee' => 'The return fee',
    'sms' => 'Messages are simulated: a verification code or a deal notice goes to your in-app inbox and no real SMS is sent.',
    'mcp' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
    'park_rule' => 'The :driver\'s ₦5,000 is paid whichever code the :buyer gives. Five wrong codes lock entry for 15 minutes.',

    'numbers' => [
        'title' => 'The numbers, in plain naira',
        'intro' => 'One example deal: a ₦150,000 laptop and a ₦5,000 driver fee.',
        'pay' => 'The :buyer pays',
        'pay_value' => '₦155,000',
        'pay_note' => 'The :buyer pays ₦155,000, held until a code is given.',
        'release_title' => 'If the :buyer gives the release code',
        'release_rows' => [['seller', 'receives', '₦147,750'], ['carrier', 'is paid', '₦5,000'], [null, 'Platform fee', '₦2,250']],
        'reject_title' => 'If the :buyer gives the reject code and the parcel comes back',
        'reject_rows' => [['buyer', 'is refunded', '₦145,000'], ['carrier', 'is paid, both trips', '₦10,000'], [null, 'Platform fee', '₦0']],
        'rule' => 'The platform fee is 1.5% of the item price, ₦2,250 here, taken from the :vendor\'s share. A returned parcel has no fee.',
        'total' => 'Total',
    ],

    'faq' => [
        'title' => 'Questions',
        'items' => [
            ['Why is the driver paid when the parcel is rejected?', 'The driver carried it. Paid either way, the :driver has no reason to push the :buyer to give the release code before the carton is open.'],
            ['What if I do nothing after the parcel arrives?', 'After 48 hours the :vendor and the :driver are paid, and the parcel stays at the :destination at your risk.'],
            ['Who decides a dispute?', 'A person: the :resolver. They decide the split by hand, and it must add up exactly.'],
        ],
    ],
];
