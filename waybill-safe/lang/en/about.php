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

    // Moved off the landing page (owner, 21 Nov): who does what, the AI line and the ledger, one short block each.
    'people' => [
        'title' => 'Who does what',
        'body' => 'The :vendor sends the link, the :buyer pays and gives a code, the :driver takes it, the :resolver settles disputes.',
    ],
    'ai' => [
        'title' => 'Connect your own AI',
        'body' => 'Your AI can quote, draft, track and cancel deal links. It cannot approve, pay or see a code.',
    ],
    'ledger' => [
        'title' => 'The ledger',
        'body' => 'Whole kobo, balanced postings, entries added and never edited.',
    ],

    'numbers' => [
        'title' => 'The numbers, in plain naira',
        'intro' => 'A ₦150,000 laptop and a ₦5,000 driver fee.',
        'pay' => 'The :buyer pays',
        'pay_value' => '₦155,000',
        'pay_note' => 'The :buyer pays ₦155,000, held until a code is given.',
        'release_title' => 'If the :buyer gives the release code',
        'release_rows' => [['seller', 'receives', '₦147,750'], ['carrier', 'is paid', '₦5,000'], [null, 'Platform fee', '₦2,250']],
        'reject_title' => 'If the :buyer gives the reject code and the parcel comes back',
        'reject_rows' => [['buyer', 'is refunded', '₦145,000'], ['carrier', 'is paid, both trips', '₦10,000'], [null, 'Platform fee', '₦0']],
        'rule' => 'The fee is 1.5% of the item price, taken from the :vendor\'s share. A returned parcel has no fee.',
        'total' => 'Total',
    ],

    'faq' => [
        'title' => 'Questions',
        'items' => [
            ['Why is the driver paid when the parcel is rejected?', 'The driver carried it, and is paid either way.'],
            ['What if I do nothing after the parcel arrives?', 'After :pickup the :vendor and the :driver are paid; the parcel waits at the :destination.'],
            ['Who decides a dispute?', 'A person: the :resolver. The split is decided by hand and must add up exactly.'],
        ],
    ],
];
