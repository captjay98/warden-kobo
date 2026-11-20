<?php

declare(strict_types=1);

// About this demo (the full details moved off the landing page, 20 Nov 2026). Words only.
// :buyer, :vendor, :driver, :origin, :destination and :resolver are role labels from config/roles.php (RoleLabel::inSentence), never typed here.
// Every number is true of this app: item ₦150,000 + driver fee ₦5,000 = ₦155,000; fee 1.5% of the item price = ₦2,250.
return [
    'title' => 'About this demo',
    'sandbox' => 'This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.',
    'toc_label' => 'On this page',
    'toc' => ['numbers' => 'The numbers', 'people' => 'Who sees what', 'attacks' => 'What can go wrong', 'limits' => 'Limits', 'faq' => 'Questions', 'return_fee' => 'The return fee'],
    'park_rule' => 'The :driver\'s ₦5,000 is locked when the :buyer pays and is paid whichever code the :buyer gives, so a driver who cannot lose by waiting wants the carton opened first. Five wrong codes lock the keypad for 15 minutes.',

    'people' => [
        'title' => 'Who sees what',
        'col_role' => 'Who',
        'col_does' => 'What they see and can do',
        'intro' => 'Each person sees only their own part of the deal, and only the buttons they are allowed to press. ',
        'vendor' => ['screen' => 'New deal', 'body' => 'Types the item and the price. Sees the split before sharing the link: ₦147,750 for the :vendor.', 'field_item' => 'Laptop', 'field_price' => 'Price', 'you_get' => 'You receive', 'button' => 'Create deal link'],
        'buyer' => ['screen' => 'Waybill', 'body' => 'Reads the exact terms, pays into hold, and later opens the carton and chooses a code.', 'you_pay' => 'You pay', 'button' => 'Pay ₦155,000 into hold'],
        'driver' => ['screen' => 'Driver\'s copy', 'body' => 'Takes the parcel, logs the arrival and types the code the :buyer reads out. Paid either way.', 'fee' => 'Your fee', 'label' => 'Buyer\'s code', 'note' => 'Five wrong codes lock entry for 15 minutes.'],
        'park' => ['screen' => 'Parcel is back', 'body' => 'The :origin logs a rejected parcel back, which is what unlocks the refund.', 'button' => 'The parcel is back at Jibowu'],
        'resolver' => ['screen' => 'Dispute', 'body' => 'Decides a disputed deal by hand. The split must add up to the last kobo.', 'held' => '₦155,000 held', 'left' => '₦0.00 left to allocate', 'button' => 'Pay out this split'],
    ],

    'attacks' => [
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

    'numbers' => [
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

    'limits' => [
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
        'title' => 'Questions',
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
];
