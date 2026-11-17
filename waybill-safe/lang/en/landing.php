<?php

declare(strict_types=1);

// The marketing landing page M0 (R26.1 to R26.3, design 20.8, docs/ui/screens.md). Words only; the layout uses theme tokens.
// :buyer, :vendor and :driver are role labels from config/roles.php (RoleLabel::inSentence), never typed here.
return [
    'meta_description' => 'WaybillSafe holds a buyer\'s money until the parcel is opened at the destination motor park. A sandbox demo: no real money moves.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_how' => 'How it works',
    'nav_built' => 'Built on Warden + Kobo',

    'kicker' => 'Money that waits for the parcel',
    'title' => 'Pay only when the parcel is in your hands',
    'lede' => 'WaybillSafe holds the :buyer\'s money until the carton is opened at the destination motor park, so someone who has never met the :vendor pays only for what arrives.',
    'fee' => 'The fee is 1.5% of the item price and comes out of the :vendor\'s share.',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',

    // The hero waybill ticket, drawn with the app's own components.
    'ticket' => [
        'head' => 'Waybill',
        'kicker' => 'Sealed parcel · laptop',
        'from' => 'Pick up',
        'to' => 'Drop',
        'copy' => 'Buyer\'s copy',
        'item' => 'Laptop',
        'fee' => 'Driver\'s waybill fee',
        'total' => 'You pay',
        'stamp' => 'In hold',
        'stub' => 'Example amounts',
    ],

    'new' => [
        'title' => 'Two rules that make the motor park work for you',
        'one_title' => 'The driver is paid either way',
        'one_body' => 'The :driver\'s ₦5,000 is locked when you pay, and it is paid whichever code you give. A driver who cannot lose by waiting wants you to open the carton, check the item, and only then choose.',
        'one_stamp' => 'Fee locked',
        'one_prompt' => 'Let the buyer open the carton, then type the code they read out.',
        'one_note' => 'Paid ₦5,000 whichever code the :buyer gives.',
        'two_title' => 'A rejected parcel goes back before any refund',
        'two_body' => 'If the item is wrong, give the reject code. The :driver carries the sealed parcel back to the origin park. Your ₦145,000 is paid only after the origin park logs it as returned, so nobody ends up with both the parcel and the money.',
        'two_stamp' => 'Back at origin',
        'two_refund' => 'Refund to the :buyer',
        'two_trip' => 'Return trip to the :driver',
        'two_hold' => 'Held until the park logs it',
        'two_chip' => 'Waiting for the origin park',
    ],

    'how' => 'How a deal works',
    'steps' => [
        '1' => [
            'title' => 'Share the deal link',
            'body' => 'The :vendor sends the :buyer a link with the exact price and the :driver\'s fee. The link carries a fingerprint of those terms, so both sides agree to the same deal.',
            'fingerprint' => 'Deal fingerprint',
        ],
        '2' => [
            'title' => 'Pay into hold',
            'body' => 'The :buyer pays ₦155,000 into hold and the :vendor cannot touch it. If no driver takes the parcel within 24 hours, all of it goes back.',
            'held' => 'Held',
            'held_line' => 'In hold',
            'vendor_line' => 'Paid to the vendor',
            'driver_line' => 'Paid to the driver',
        ],
        '3' => [
            'title' => 'Open the carton, then give a code',
            'body' => 'Release pays the :vendor ₦147,750 and the :driver ₦5,000. Reject sends the parcel back and refunds ₦145,000.',
            'release' => 'Release code',
            'release_when' => 'It\'s right',
            'release_stamp' => 'Release',
            'reject' => 'Reject code',
            'reject_when' => 'Wrong, broken or empty',
            'reject_stamp' => 'Reject',
            'example' => 'Example codes',
        ],
    ],

    'built' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'WaybillSafe and InputRun are two apps on one skeleton. Kobo keeps the ledger in whole kobo. Warden approves only the exact deal that was agreed. One deal state machine decides every payout.',
        'other' => 'InputRun is the other app: an AI buys farm inputs for a farmer and cannot pay for them.',
        'link' => 'Open InputRun',
    ],
];
