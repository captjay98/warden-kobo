<?php

declare(strict_types=1);

/*
 * Landing v3 (21 Nov 2026): docs/ui/landing-v3/waybill-safe-copy.md, with the owner's hero line. Order: hero (+ the docked proof
 * strip) -> promises -> how -> product -> roles -> nigeria -> safety -> heist -> judges -> start (the close, joined to the footer).
 * The images are real screenshots in public/images/landing/ (sandbox data).
 */

// Role words are placeholders filled from config/roles.php by the view (RoleLabel): :vendor, :buyer, :driver, :origin, :destination
// and :resolver in a sentence ("chat vendor"), :vendor_label and :driver_label as written in the roles table ("Chat vendor").
// Every number is true of this app: item ₦150,000 + driver fee ₦5,000 = ₦155,000; release ₦147,750 + ₦5,000 + ₦2,250 fee (1.5% of the
// item price); reject ₦145,000 back + ₦10,000 to the driver for both trips; deadlines 24/72/48/72/48 hours.
return [
    'meta_description' => 'WaybillSafe runs a chat sale from deal link to payout: the buyer\'s money waits in a hold until the carton is opened at the destination motor park. A sandbox demo: no real money moves.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_how' => 'How it works',
    'nav_product' => 'What it does',
    'nav_roles' => 'Who uses it',
    'nav_safety' => 'Safety',
    'nav_rob' => 'Try to rob it',
    'menu' => 'Menu',
    'menu_close' => 'Close menu',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'judge_sign_in' => 'Judge sign in',
    'shot_label' => 'Real app · sandbox data',

    // The owner's words, one key each, so they can be reworded without touching the view.
    'hero' => [
        'title' => 'The trust layer for Nigeria\'s chat-to-motor-park trade.',
        'sub' => 'WaybillSafe runs the whole deal between a :vendor, a :buyer and the motor parks in between: a locked deal link, the :buyer\'s money in a hold, a handover and a deadline at every park, and one split payout when the :buyer gives the code.',
        'micro' => 'Sandbox: no real money moves · Sign up with a phone number',
        'console_alt' => 'The judge console after release: deal state completed and released, where the ₦155,000 went (₦147,750, ₦5,000, ₦2,250), the timeline, three Warden checks done and the ledger tape.',
        'phone_alt' => 'The buyer\'s pay screen on a phone: the waybill from Jibowu to Kawo, ₦150,000 plus a ₦5,000 driver fee, ₦155,000 to pay.',
    ],

    'proof_label' => 'The rules of every deal',
    'proof' => [
        ['label' => ':Buyer\'s money', 'value' => 'Held until a code is given'],
        ['label' => ':driver_label', 'value' => 'Paid ₦5,000 on either code'],
        ['label' => 'Wrong codes', 'value' => 'Five tries, then a 15-minute lock'],
        ['label' => 'Platform fee', 'value' => '1.5% of the item price'],
    ],

    'promises' => [
        'title' => 'Three promises on every deal',
        'items' => [
            ['icon' => 'user', 'role' => 'buyer', 'text' => 'The :buyer pays into a hold, opens the carton, then decides.'],
            ['icon' => 'message-square', 'role' => 'seller', 'text' => 'The :vendor ships to a stranger with the money already held.'],
            ['icon' => 'truck', 'role' => 'carrier', 'text' => 'The driver is paid for the trip whatever the :buyer finds in the box.'],
        ],
    ],

    'how' => [
        'title' => 'How a deal moves from chat to carton',
        'lede' => 'Every judge starts with this deal: a ₦150,000 item and a ₦5,000 driver fee, Jibowu to Kawo.',
        'steps' => [
            ['title' => 'Send the deal link', 'body' => 'The :vendor sets the price, the driver fee and both parks, then shares one link.'],
            ['title' => 'Pay into the hold', 'body' => 'The :buyer pays ₦155,000. No driver handover in 24 hours, and all of it goes back.'],
            ['title' => 'Hand it to the driver', 'body' => 'The vendor records dispatch with a photo of the waybill. The driver has 72 hours to arrive.'],
            ['title' => 'Open the carton, then give a code', 'body' => 'With the driver watching, the :buyer checks the parcel and gives one of the two codes.'],
        ],
        'split_title' => 'Where the ₦155,000 goes',
        'split_alt' => 'The release split card: Where ₦155,000 went, ₦147,750 to the chat vendor, ₦5,000 to the Motor Park Driver and a ₦2,250 platform fee.',
        'reject' => 'On a reject, the :buyer gets ₦145,000 once the parcel is back at the origin park, and the driver gets ₦10,000 for both trips.',
        'rule_link' => 'Read the return-fee rule',
        'reject_chip' => 'Reject',
    ],

    'product' => [
        'title' => 'Six parts of every WaybillSafe deal',
        'cards' => [
            ['img' => 'product-pay', 'phone' => true, 'title' => 'Locks the terms with a fingerprint', 'body' => 'The :buyer sees a fingerprint of the exact terms. Change one naira and it no longer matches.', 'alt' => 'The lower half of the buyer\'s pay screen: the two steps at the park, the deal fingerprint and the button Pay ₦155,000 into hold.'],
            ['img' => 'product-hold', 'phone' => false, 'title' => 'Holds the money until a code', 'body' => '₦155,000 waits where the :vendor cannot reach it. Before dispatch the :buyer can cancel for a full refund.', 'alt' => 'The buyer\'s tracking screen in the judge console: the money is held, 23 hours 59 minutes to dispatch, and Cancel and get ₦155,000 back.'],
            ['img' => 'product-codes', 'phone' => true, 'title' => 'Gives the buyer two codes', 'body' => 'A four-digit release code and reject code, shown once and stored hashed.', 'alt' => 'The buyer\'s Your parcel is here screen with the release code and the reject code, both hidden as four dots.'],
            ['img' => 'product-keypad', 'phone' => true, 'title' => 'Takes the code on a keypad', 'body' => 'The driver enters the :buyer\'s code at the destination park, in front of the :buyer.', 'alt' => 'The Motor Park Driver\'s copy: a ₦5,000 fee, an empty code box, the number keypad and the line about the 15-minute lock.'],
            ['img' => 'product-split', 'phone' => true, 'title' => 'Pays everyone in one split', 'body' => '₦147,750 to the :vendor, ₦5,000 to the driver and the ₦2,250 platform fee, posted together or not at all.', 'alt' => 'The tracking screen after release on a phone: Released, and where ₦155,000 went in three lines.'],
            ['img' => 'product-ledger', 'phone' => false, 'title' => 'Keeps a ledger that balances', 'body' => 'Every amount is a debit and a credit in whole kobo, and a refund is a new posting.', 'alt' => 'The ledger tape: six postings in kobo, from the processor clearing account through the hold to the seller, the carrier and the platform fee.'],
        ],
    ],

    'roles' => [
        'title' => 'Five people. One waybill.',
        'lede' => 'Each person sees only their own deals, and a role comes from the deal\'s records, never from the phone.',
        'cards' => [
            ['icon' => 'message-square', 'roles' => ['seller'], 'body' => 'Sends the deal link, hands the parcel to a driver in 24 hours and is paid ₦147,750 on release.'],
            ['icon' => 'user', 'roles' => ['buyer'], 'body' => 'Pays ₦155,000 into the hold, opens the carton at the park and gives one code, or opens a dispute.'],
            ['icon' => 'truck', 'roles' => ['carrier'], 'body' => 'Joins by a phone invite, logs arrival, enters the code and is paid ₦5,000 either way.'],
            ['icon' => 'map-pin', 'roles' => ['origin', 'destination'], 'body' => 'Staff assigned to one park. The origin park logs a rejected parcel back before any refund.'],
            ['icon' => 'scale', 'roles' => ['resolver'], 'body' => 'A person who splits a disputed hold by hand, to the last kobo.'],
        ],
        'park_title' => 'Origin and Destination Motor Park',
        'payout' => 'Vendors and drivers add a payout account first.',
    ],

    'nigeria' => [
        'title' => 'Built for how goods really move in Nigeria',
        'lede' => 'WaybillSafe follows a chat sale\'s trip: a waybill at one motor park, a driver on the road, a :buyer at another.',
        'rows' => [
            ['title' => 'Six parks in five cities', 'body' => 'Jibowu and Ojota in Lagos, Kawo in Kaduna, Utako in Abuja, Naibawa in Kano and Iwo Road in Ibadan.'],
            ['title' => 'Whole kobo, every time', 'body' => '₦155,000 is stored as 15,500,000 kobo, so a three-way split never gains or loses a kobo.'],
            ['title' => 'A phone number, no email', 'body' => 'Sign up with a name, a phone number and a password.'],
            ['title' => 'The deal link goes to the chat', 'body' => 'Share link opens your phone\'s share sheet with the :buyer\'s three steps already written.'],
            ['title' => 'Laid out for small phones', 'body' => 'Designed at 390 pixels, checked at 360, buttons at least 44 pixels tall. Nothing to install.'],
        ],
        'alt' => 'The buyer\'s pay screen at desktop width: the steps at Kawo Park beside the waybill from Jibowu to Kawo, Lagos to Kaduna, ₦155,000 to pay.',
    ],

    'safety' => [
        'title' => 'Hard limits on every payout',
        'lede' => 'Warden, the approval gate inside WaybillSafe, checks the approved terms again at the moment of payout.',
        'rows' => [
            ['icon' => 'circle-check', 'title' => 'Checks three things before paying', 'body' => 'Terms and payout accounts must match the approval, and every posting must balance. A change pays nothing and goes to a person.'],
            ['icon' => 'clock', 'title' => 'Puts a clock on every step', 'body' => '24 hours to dispatch, 72 to arrive, 48 to pick up, 72 to return and 48 to collect, then a refund, a payout or a person.'],
        ],
        'alt' => 'The Warden inspector: drafted by the app, approved fingerprint matches, and three checks marked Done: payload unchanged, payout accounts unchanged, ledger balanced.',
        'ai_title' => 'Connect your own AI',
        'ai_tagline' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'ai_body' => 'Eight MCP tools let your AI quote, draft, track and cancel deal links. None can approve, pay or touch a code.',
        'limits_title' => 'Limits of this sandbox',
        'limits' => [
            'Payments run on a deterministic sandbox processor: no live Paystack and no real money.',
            'Holding customers\' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.',
            'Disputes are decided by a person.',
            'SMS is simulated: phone check codes, invites and deal notices go to your in-app inbox, so the phone check proves nothing about who owns the number.',
            'Codes are four digits, 10,000 values. A real launch would use longer codes or the :buyer\'s own payment check.',
        ],
    ],

    'heist' => [
        'title' => 'A ₦155,000 vault judges can try to rob',
        'lede' => 'Break It runs each attack on a naive wallet and on WaybillSafe, and reads every figure back from database rows.',
        'total_fallback' => 'Every try is counted here.',
        'held' => 'Held',
        'moves_label' => 'The five attacks',
        'moves' => [
            ['name' => 'Duplicate webhook', 'body' => 'one payment notice, sent twice.'],
            ['name' => 'Double release', 'body' => 'two releases at the same moment.'],
            ['name' => 'Price changed', 'body' => 'the price edited after approval.'],
            ['name' => 'Account swapped', 'body' => 'the payout account changed after approval.'],
            ['name' => 'Hostile agent', 'body' => 'a real AI client tries to approve and pay.'],
        ],
        'more' => 'Under More attacks: guess the code, edit the approved text and add a fee at the door.',
        'result' => 'On a duplicate notice the naive wallet shows ₦310,000 for one ₦155,000 payment. WaybillSafe writes no rows and still holds ₦155,000.',
        'alt' => 'Break It after one attack: Stolen ₦0 of ₦155,000, the five attack buttons, and the duplicate webhook board with the naive wallet at ₦310,000 and Warden + Kobo holding ₦155,000.',
    ],

    'judges_section' => [
        'title' => 'A private sandbox for every judge',
        'lede' => 'The access code in the testing instructions opens your own workspace with a funded deal.',
        'rows' => [
            ['icon' => 'user', 'title' => 'Play all five roles', 'body' => 'Switch tabs between the :vendor, :buyer, :driver, :origin and :resolver.'],
            ['icon' => 'hourglass', 'title' => 'Move time with the Time Machine', 'body' => 'Jump 24, 48 or 72 hours. Only your workspace\'s clock moves.'],
            ['icon' => 'message-square', 'title' => 'Read the SMS inbox', 'body' => 'Every deal message lands there; none is sent.'],
            ['icon' => 'file-text', 'title' => 'Watch the checks and the ledger', 'body' => 'The Warden inspector shows each check; the ledger tape shows each posting in kobo.'],
        ],
        'dollars' => 'Show dollars uses a fixed rate of ₦1,400 = $1.',
        'alt' => 'The judge console with the Chat vendor tab open on Hand it to the driver, the deal funded with 24 hours to dispatch and three Warden checks done.',
    ],

    'start' => [
        'title' => 'A full deal, from chat link to payout',
        'lede' => 'Sign up with your phone number to send or pay a deal link.',
        'micro' => 'Sandbox: no real money moves.',
    ],

    // The About page's "try it" card still reads this heading.
    'close' => [
        'title' => 'Try a deal in the sandbox',
    ],

    'footer' => [
        'label' => 'Site',
        'product' => 'Product',
        'account' => 'Account',
        'about_group' => 'About',
        'about' => 'About this demo',
        'numbers' => 'The numbers',
        'return_fee' => 'The return fee',
        'faq' => 'Questions',
        'legal' => '© 2026 WaybillSafe · Sandbox demo: no real money moves · Built on the open-source Warden + Kobo package.',
    ],

    // Kept from v2 for the account-page aside (removed in account v2); not read by the landing.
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
