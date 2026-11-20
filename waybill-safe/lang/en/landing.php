<?php

declare(strict_types=1);

/*
 * Design note (M0 landing v2, 20 Nov 2026): five sections, one idea each, one real product visual in the hero.
 * Order: hero (one phone with the hold) -> problem (3 cards) -> how (4 steps + the release split) -> try to rob it
 * (the five attacks, optional live total) -> close (honesty line, Sign up, Full details).
 * Everything else (fees, roles, attack table, FAQ, limits) lives on About (lang/en/about.php).
 */

// :buyer, :vendor, :driver, :origin, :destination and :resolver are role labels from config/roles.php (RoleLabel::inSentence), never typed here.
// Every number on the page is true of this app: item ₦150,000 + driver fee ₦5,000 = ₦155,000; fee 1.5% of the item price = ₦2,250.
return [
    'meta_description' => 'WaybillSafe holds a buyer\'s money until the parcel is opened at the destination motor park. A sandbox demo: no real money moves.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_how' => 'How it works',
    'nav_rob' => 'Try to rob it',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',

    'title' => 'Pay only when the parcel is in your hands',
    'lede' => 'WaybillSafe holds the :buyer\'s ₦155,000 until the carton is opened at the destination motor park, so a :vendor met in a chat is paid only for what arrives.',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',
    'sandbox_line' => 'Sandbox: no real money moves.',

    // The hero visual: the buyer's waybill on one phone.
    'phone' => [
        'buyer' => 'Buyer\'s phone',
        'pay' => 'Pay ₦155,000 into hold',
        'head' => 'Waybill',
        'stamp' => 'In hold',
        'from' => 'Pick up',
        'to' => 'Drop',
        'item' => 'Laptop',
        'fee' => 'Driver\'s waybill fee',
        'total' => 'You pay',
    ],

    'problem' => [
        'title' => 'Why chat deals go wrong',
        'cards' => [
            ['icon' => 'message-square', 'title' => 'Pay before it ships', 'body' => 'The :buyer sends money to an account number from a chat, for a parcel still at the park.'],
            ['icon' => 'shield-alert', 'title' => 'Open a wrong box', 'body' => 'If the carton is empty or wrong, nobody holds the money and there is no one to ask.'],
            ['icon' => 'truck', 'title' => 'Send a parcel back', 'body' => 'Who pays the return trip, and who keeps the money meanwhile, is left to argument.'],
        ],
    ],

    'how' => [
        'title' => 'How a deal works',
        'steps' => [
            ['title' => 'Share the deal link', 'body' => 'The :vendor sends the exact price and driver fee, locked by a fingerprint.'],
            ['title' => 'Pay into hold', 'body' => 'The :buyer pays ₦155,000. The :vendor cannot touch it. No driver in 24 hours: all of it goes back.'],
            ['title' => 'Open the carton, give a code', 'body' => 'The :buyer opens the parcel at the :destination, then gives the :driver a release or reject code.'],
            ['title' => 'Get paid from the hold', 'body' => 'Release pays the :vendor and the :driver. Reject refunds the :buyer once the :origin logs the parcel back.'],
        ],
        'split_title' => 'On release, from ₦155,000',
        'split_rows' => [['seller', 'receives', '₦147,750'], ['carrier', 'is paid', '₦5,000'], [null, 'Platform fee', '₦2,250']],
        'split_total' => 'Total',
        'split_chip' => 'Paid',
    ],

    'rob' => [
        'title' => 'Try to rob it',
        'lede' => 'Five attacks run against a naive wallet and against this one. A person approves; only Warden pays.',
        'moves' => ['Replay a payment', 'Release twice at once', 'Change the price after approval', 'Swap the payout account', 'Send a hostile AI agent'],
        'moves_label' => 'The five attacks',
        'total_fallback' => 'Every try is counted here.',
        
        'total_label' => 'Heists tried and money stolen',
    ],

    'close' => [
        'title' => 'Try a deal in the sandbox',
        'honesty' => 'No real money moves and there is no live Paystack. Holding customers\' money in production needs a licensed escrow or trustee partner: this is a ledger and approval-gate package, not a deposit holder. Disputes are decided by a person. No real SMS is sent.',
        'details' => 'Full details',
    ],

    'footer' => [
        'label' => 'Site',
        'about' => 'About this demo',
        'built' => 'Built on the open-source Warden + Kobo package.',
    ],

    // Used by the account-page aside (partials/account-aside.blade.php), not by the landing.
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
    'steps' => [
        3 => [
            'release' => 'Release code',
            'release_when' => 'It\'s right',
            'release_stamp' => 'Release',
            'reject' => 'Reject code',
            'reject_when' => 'Wrong, broken or empty',
            'reject_stamp' => 'Reject',
        ],
    ],
];
