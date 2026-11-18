<?php

declare(strict_types=1);

/*
 * Design note (M0 Marketing Landing — WaybillSafe):
 * 1. Concept: One continuous motor-park waybill being stamped and routed from dispatch to payout.
 * 2. Header: Sticky dispatch-board top bar with a dark route-ticker strip (WS-4821 · JIBOWU -> KAWO),
 *    yellow logo tile, 5 section anchors, Sign in, and primary yellow Sign up; subtle scroll shadow.
 * 3. Section device: Stamped waybill serials (WS-01..WS-09), dashed tear lines, rotated stamps, route arrows.
 * 4. Grid: Full-bleed section grounds, up to 1360px container, 32px gutters from 1280px (24px tablet, 16px phone).
 * 5. Order: Hero (overlapping buyer phone + driver keypad) -> Dispatch proof strip -> #rule (park rule) ->
 *    #how (4-step waybill) -> #problem (3 buyer questions + rule tickets) -> #roles (5 mini screens) ->
 *    #fees (tear-off ticket + payout slips) -> #risks (1/3 + 2/3 incident table) -> #honesty -> #faq -> #start.
 */

// The marketing landing page M0 (R26.1 to R26.3, design 20.8, docs/ui/screens.md). Words only; the layout uses theme tokens.
// :buyer, :vendor, :driver, :origin, :destination and :resolver are role labels from config/roles.php (RoleLabel::inSentence), never typed here.
// Every number on the page is true of this app: item ₦150,000 + driver fee ₦5,000 = ₦155,000; fee 1.5% of the item price = ₦2,250.
return [
    'meta_description' => 'WaybillSafe holds a buyer\'s money until the parcel is opened at the destination motor park. A sandbox demo: no real money moves.',
    'skip' => 'Skip to the page',
    'ticker' => [
        'serial' => 'WAYBILL NO. WS-4821',
        'route' => 'JIBOWU -> KAWO',
        'mode' => 'SANDBOX DISPATCH',
        'fee' => 'FEE 1.5% · HELD IN WHOLE KOBO',
    ],
    'serials' => [
        'hero' => 'DISPATCH WS-4821',
        'rule' => 'WS-01 · PARK RULE',
        'how' => 'WS-02 · ROUTE SEQUENCE',
        'problem' => 'WS-03 · WHY CHAT DEALS FAIL',
        'roles' => 'WS-04 · FIVE SCREENS',
        'fees' => 'WS-05 · MONEY & SPLIT',
        'risks' => 'WS-06 · INCIDENT LOG',
        'honesty' => 'WS-07 · SANDBOX LIMITS',
        'faq' => 'WS-08 · QUESTIONS',
        'cta' => 'WS-09 · DISPATCH',
    ],
    'nav_label' => 'Main',
    'nav_how' => 'How it works',
    'nav_rule' => 'The park rule',
    'nav_roles' => 'Who sees what',
    'nav_fees' => 'Fees',
    'nav_risks' => 'What can go wrong',
    'nav_faq' => 'FAQ',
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

    // The hero: the real buyer's waybill and the driver's code keypad, drawn as phone screens.
    'phone' => [
        'buyer' => 'Buyer\'s phone',
        'driver' => 'Driver\'s phone',
        'pay' => 'Pay ₦155,000 into hold',
        'fingerprint' => 'Deal fingerprint',
        'agree' => 'You are agreeing to exactly these terms.',
        'enter' => 'Buyer\'s code',
        'paid_either' => 'You are paid ₦5,000 whichever code they give.',
    ],
    'proof_label' => 'In short',
    'proof' => [
        ['icon' => 'lock', 'title' => 'Held until the carton is opened', 'body' => 'The :vendor cannot touch the money while the parcel is on the road.'],
        ['icon' => 'truck', 'title' => 'The driver is paid either way', 'body' => 'So the :driver has no reason to rush the :buyer.'],
        ['icon' => 'user', 'title' => 'A person decides disputes', 'body' => 'No code, no bot and no AI settles an argument.'],
    ],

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

    // The problem, in the questions a buyer asks before paying someone known only from a chat.
    'problem' => [
        'kicker' => 'The problem',
        'title' => 'Paying a stranger in a chat is a leap of faith',
        'intro' => 'The :vendor shows a photo in a chat and sends an account number. The :buyer is asked to pay first, for a parcel that has not left the park. These are the questions every :buyer asks.',
        'q' => [
            [
                'tag' => '24H HOLD',
                'stamp' => 'Auto-refund',
                'metric' => '₦155,000',
                'title' => '"If I pay first, will the parcel ever come?"',
                'body' => 'Here the money goes into a hold, not to the :vendor. If no driver takes the parcel within 24 hours, all ₦155,000 goes back to the :buyer.',
            ],
            [
                'tag' => 'OPEN FIRST',
                'stamp' => 'Two codes',
                'metric' => '4-digit code',
                'title' => '"What if the box is empty or wrong?"',
                'body' => 'The :buyer opens the carton at the destination park with the driver watching. Only then does the :buyer choose a code: release if it is right, reject if it is not.',
            ],
            [
                'tag' => 'ORIGIN LOG',
                'stamp' => 'Sealed return',
                'metric' => '₦145,000',
                'title' => '"And if I send it back, who pays?"',
                'body' => 'The parcel must be logged back at the origin park before the :buyer is refunded. Nobody is left holding both the parcel and the money.',
            ],
        ],
    ],

    // The lead idea: the motor-park incentive.
    'rule' => [
        'kicker' => 'The idea behind it',
        'title' => 'The motor park is part of the deal, so it is built to be honest',
        'intro' => 'Most schemes ask you to trust a person. This one gives the people on the road a reason to do the right thing.',
        'one_title' => 'The driver is paid either way',
        'one_body' => 'The :driver\'s ₦5,000 is locked when the :buyer pays, and it is paid whichever code the :buyer gives. A driver who cannot lose by waiting wants the :buyer to open the carton, check the item, and only then choose.',
        'one_stamp' => 'Fee locked',
        'one_prompt' => 'Let the buyer open the carton, then type the code they read out.',
        'one_note' => 'Paid ₦5,000 whichever code the :buyer gives.',
        'two_title' => 'A rejected parcel goes back before any refund',
        'two_body' => 'If the item is wrong, the :buyer gives the reject code. The :driver carries the sealed parcel back to the :origin. The :buyer\'s ₦145,000 is paid only after the :origin logs it as returned, so nobody ends up with both the parcel and the money.',
        'two_stamp' => 'Back at origin',
        'two_refund' => 'Refund to the :buyer',
        'two_trip' => 'Return trip to the :driver',
        'two_hold' => 'Held until the park logs it',
        'two_chip' => 'Waiting for the origin park',
        'lock' => 'Five wrong codes lock the keypad for 15 minutes.',
    ],

    'how' => 'How a deal works',
    'how_intro' => 'Four steps from a chat message to money in the right accounts.',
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
            'vendor_line' => 'Paid to the :vendor',
            'driver_line' => 'Paid to the :driver',
        ],
        '3' => [
            'title' => 'Open the carton, then give a code',
            'body' => 'The :driver logs the arrival at the :destination and the :buyer opens the carton. Then the :buyer gives the :driver one of two codes.',
            'release' => 'Release code',
            'release_when' => 'It\'s right',
            'release_stamp' => 'Release',
            'reject' => 'Reject code',
            'reject_when' => 'Wrong, broken or empty',
            'reject_stamp' => 'Reject',
            'example' => 'Example codes',
        ],
        '4' => [
            'title' => 'Everyone is paid from the hold',
            'body' => 'Release pays the :vendor ₦147,750 and the :driver ₦5,000, and ₦2,250 is the platform fee. Reject sends the parcel back and refunds ₦145,000 once the :origin logs it. If the :buyer does nothing for 48 hours after the parcel arrives, it is released.',
            'fee' => 'Platform fee',
            'chip' => 'Paid',
        ],
    ],

    'roles' => [
        'kicker' => 'Who sees what',
        'title' => 'Five people, five screens, one deal',
        'intro' => 'Each person sees only their own part of the deal, and only the buttons they are allowed to press. These are the real screens, drawn small.',
        'vendor' => ['screen' => 'New deal', 'body' => 'Types the item and the price. Sees the split before sharing the link: ₦147,750 for the :vendor.', 'field_item' => 'Laptop', 'field_price' => 'Price', 'you_get' => 'You receive', 'button' => 'Create deal link'],
        'buyer' => ['screen' => 'Waybill', 'body' => 'Reads the exact terms, pays into hold, and later opens the carton and chooses a code.', 'you_pay' => 'You pay', 'button' => 'Pay ₦155,000 into hold'],
        'driver' => ['screen' => 'Driver\'s copy', 'body' => 'Takes the parcel, logs the arrival and types the code the :buyer reads out. Paid either way.', 'fee' => 'Your fee', 'label' => 'Buyer\'s code', 'note' => 'Five wrong codes lock entry for 15 minutes.'],
        'park' => ['screen' => 'Parcel is back', 'body' => 'The :origin logs a rejected parcel back, which is what unlocks the refund.', 'button' => 'The parcel is back at Jibowu'],
        'resolver' => ['screen' => 'Dispute', 'body' => 'Decides a disputed deal by hand. The split must add up to the last kobo.', 'held' => '₦155,000 held', 'left' => '₦0.00 left to allocate', 'button' => 'Pay out this split'],
    ],

    'risks' => [
        'kicker' => 'What can go wrong',
        'title' => 'What happens when something goes wrong',
        'intro' => 'The first five are the attacks in the sandbox\'s Break It drawer, run against a deliberately naive wallet and against this one. The rest are the ordinary ways a deal goes off the road.',
        'summary_label' => 'In the Break It drawer',
        'summary_value' => 'Five of these you can run yourself',
        'attempt' => 'What goes wrong',
        'result' => 'What happens',
        'rows' => [
            ['The same payment notification arrives twice', 'It is counted once. The hold stays ₦155,000.'],
            ['Two release requests arrive at the same moment', 'One pays out, once. The other is refused.'],
            ['The price is changed after the :buyer approved it', 'Refused. Money moves only for the exact terms that were approved; a person decides.'],
            ['The :vendor\'s payout account is swapped after approval', 'Refused. The payment stops, the held money is frozen and a person decides.'],
            ['A hostile AI agent tries to approve a deal and pay itself', 'Refused. An AI can only draft a deal link. It cannot approve or pay.'],
            ['The :vendor never hands the parcel to a driver', 'After 24 hours the :buyer gets all ₦155,000 back.'],
            ['The :buyer does nothing after the parcel arrives', 'After 48 hours the :vendor and the :driver are paid, and the parcel stays at the :destination at the :buyer\'s risk.'],
            ['Someone guesses the code', 'Five wrong codes lock entry for 15 minutes.'],
            ['A rejected parcel is not logged back in time', 'After 72 hours the :vendor and the :driver are paid from the hold and the :buyer is not refunded.'],
            ['The :buyer opens a dispute', 'The payment stops. The :resolver, a person, decides the split.'],
        ],
    ],

    'fees' => [
        'kicker' => 'Fees and money',
        'title' => 'The numbers, in plain naira',
        'intro' => 'One reference deal: a ₦150,000 laptop and a ₦5,000 driver fee. Money is counted in whole kobo, never in fractions.',
        'pay' => 'The :buyer pays',
        'pay_value' => '₦155,000',
        'pay_note' => '₦150,000 for the item plus ₦5,000 for the driver, held until a code is given.',
        'release_title' => 'If the :buyer gives the release code',
        'release_rows' => [['seller', 'receives', '₦147,750'], ['carrier', 'is paid', '₦5,000'], [null, 'Platform fee', '₦2,250']],
        'reject_title' => 'If the :buyer gives the reject code and the parcel comes back',
        'reject_rows' => [['buyer', 'is refunded', '₦145,000'], ['carrier', 'is paid, both trips', '₦10,000'], [null, 'Platform fee', '₦0']],
        'rule' => 'The platform fee is 1.5% of the item price, taken from the :vendor\'s share, and ₦2,250 on this deal. The ₦5,000 return trip is taken from the ₦150,000 item hold. There is no fee on a returned parcel.',
        'total' => 'Total',
    ],

    'honesty' => [
        'kicker' => 'Honesty and safety',
        'title' => 'What is real and what is a sandbox',
        'intro' => 'WaybillSafe is a demonstration. These are the limits, stated up front.',
        'items' => [
            'It runs on a sandbox payment processor. No live Paystack, no bank and no real money.',
            'Messages are simulated. A verification code or a deal notice is written to your inbox in the app and no real SMS is sent.',
            'Holding customers\' money in production needs a licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.',
            'Disputes are decided by a person, never by a rule or an AI.',
        ],
        'about' => 'Read the full notes on About this demo',
    ],

    'faq' => [
        'kicker' => 'Questions',
        'title' => 'Frequently asked questions',
        'items' => [
            ['Is real money used?', 'No. This is a sandbox with a deterministic test payment processor. Nothing you do here moves real money.'],
            ['Why is the driver paid when the parcel is rejected?', 'The driver did the job: they carried it to the destination. Paying either way means the driver has no reason to push the :buyer to give the release code before the carton is open.'],
            ['What if the box is wrong or empty?', 'Give the reject code. The :driver takes the sealed parcel back to the :origin. When the :origin logs it as returned, the :buyer is refunded ₦145,000 and the :driver is paid for the return trip.'],
            ['What if the :vendor never sends the parcel?', 'If no driver takes it within 24 hours, the whole ₦155,000 goes back to the :buyer.'],
            ['What if I do nothing after the parcel arrives?', 'After 48 hours the deal is released automatically: the :vendor and the :driver are paid, and the parcel stays at the :destination at your risk.'],
            ['Who decides a dispute?', 'A person: the :resolver. They see the evidence and decide the split by hand. The amounts must add up exactly.'],
            ['What does it cost?', 'The platform fee is 1.5% of the item price and comes out of the :vendor\'s share. On the ₦150,000 example that is ₦2,250.'],
            ['Do I need an email address?', 'No. You sign up with a name, a phone number and a password. In this sandbox the verification code arrives in your in-app inbox.'],
        ],
    ],

    'cta' => [
        'title' => 'Try a deal in the sandbox',
        'body' => 'Create a deal, pay it into hold, open the carton and choose a code. It takes a few minutes and no real money moves.',
    ],

    'footer' => [
        'product' => 'Product',
        'demo' => 'About this demo',
        'built_title' => 'Built on Warden + Kobo',
        'about' => 'About this demo',
    ],

    'built' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'WaybillSafe is built on Warden + Kobo, an open-source package. Kobo keeps the ledger in whole kobo. Warden approves only the exact deal that was agreed. One deal state machine decides every payout.',
    ],
];
