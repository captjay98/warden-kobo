<?php

declare(strict_types=1);

/*
 * Landing v4 (21 Nov 2026): docs/ui/landing-v4/waybill-safe-copy.md, from the owner's line-by-line review of v3. Order: hero ->
 * promises -> how -> money -> product -> roles -> nigeria -> safety -> rob -> judges -> start (the close, joined to the footer).
 * The product is marketed to online vendors, buyers and drivers; judge words live only in `judges_section` and the heist.
 * No deadline duration is typed here (they are config and some trips take longer). Amounts appear once, in `money.example`,
 * labelled "Example"; MarketingLandingTest pins every figure to PayoutPlanner and config/escrow.php.
 */

// Role words are placeholders filled from config/roles.php by the view (RoleLabel): :vendor, :buyer, :driver, :origin, :destination
// and :resolver in a sentence ("online vendor"); :vendor_label and :driver_label as written in the roles table ("Online vendor"). The screenshots are real member screens
// (sandbox data) in public/images/landing/; only the judges section shows the console.
return [
    'meta_description' => 'WaybillSafe holds the buyer\'s money while a parcel travels by motor park, and pays the online vendor once the buyer opens the carton. A sandbox demo: no real money moves.',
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
    'title' => 'WaybillSafe: the trust layer for Nigeria\'s online trade',

    // The owner's h1 (kept, without "chat-to-motor-park") and the plain sub-line: one key each, so either can be reworded alone.
    'hero' => [
        'title' => 'The trust layer for Nigeria\'s online trade.',
        'sub' => 'Your money waits in a hold while the parcel travels by motor park. The :vendor is paid only after you open the carton and say it\'s right.',
        'micro' => 'Sandbox: no real money moves · Sign up with a phone number',
        'phone_alt' => 'The buyer\'s pay screen on a phone: the waybill with the item, the two parks, the price, the driver\'s fee and the total to pay.',
    ],

    'promises' => [
        'title' => 'Every side of the sale is covered',
        'label' => 'The trip, from one motor park to another',
        'stops' => [
            ['role' => 'seller', 'where' => 'Origin park', 'icon' => 'message-square', 'title' => 'Ship to a buyer you have never met', 'body' => 'The money is already in the hold before you hand the parcel to a driver.'],
            ['role' => 'carrier', 'where' => 'On the road', 'icon' => 'truck', 'title' => 'Get paid for every trip', 'body' => 'Your fee is fixed in the deal and paid whether the :buyer keeps the parcel or sends it back.'],
            ['role' => 'buyer', 'where' => 'Destination park', 'icon' => 'user', 'title' => 'See the goods before anyone is paid', 'body' => 'Open the carton at the park. Wrong or broken? The reject code sends it back and refunds the price, less the return trip.'],
        ],
    ],

    'how' => [
        'title' => 'How WaybillSafe works',
        'lede' => 'Four steps from the chat to the carton. Every step has a deadline, and the deal says what happens when one passes.',
        'steps' => [
            ['title' => 'Send a deal link', 'body' => 'The vendor sets the item price, the driver\'s fee and the two parks, then sends one link in the chat.'],
            ['title' => 'Pay into the hold', 'body' => 'The :buyer checks the exact terms and pays. If the parcel is not handed to a driver in time, all of it goes back.'],
            ['title' => 'Hand it to the driver', 'body' => 'At the origin park the vendor photographs the waybill and names the driver. The driver logs arrival at the other end.'],
            ['title' => 'Open the carton, then give a code', 'body' => 'With the driver there, the :buyer checks the parcel and gives one code: release to pay, reject to send it back.'],
        ],
    ],

    'money' => [
        'title' => 'Where the money goes',
        'lede' => 'The :buyer pays the item price plus the driver\'s fee. Nothing leaves the hold until the deal ends.',
        'outcomes' => [
            ['icon' => 'circle-check', 'title' => 'On release', 'body' => 'The vendor gets the item price less a 1.5% platform fee. The driver gets the full fee.'],
            ['icon' => 'x', 'title' => 'On reject', 'body' => 'The driver is paid for the trip there and back, from the hold. The :buyer gets the rest of the price back once the parcel is at the origin park.'],
            ['icon' => 'clock', 'title' => 'On cancel', 'body' => 'Before the parcel is handed over, the :buyer can cancel and get everything back.'],
        ],
        'rule_link' => 'Read the return-fee rule',
        // The one worked example on the page (owner, v4 rule 1). Amounts are the sample deal of config/escrow.php.
        'example' => [
            'label' => 'Example',
            'held_title' => 'Paid into the hold',
            'held' => [['Item price', '₦150,000'], ['Driver\'s fee', '₦5,000']],
            'held_total' => ['The :buyer pays', '₦155,000'],
            'release_title' => 'On release',
            'release' => [[':vendor_label', '₦147,750'], [':driver_label', '₦5,000'], ['Platform fee, 1.5%', '₦2,250']],
            'reject_title' => 'On reject',
            'reject' => [[':driver_label, both trips', '₦10,000'], ['Back to the :buyer', '₦145,000']],
        ],
    ],

    'product' => [
        'title' => 'What WaybillSafe does on every deal',
        'cards' => [
            ['img' => 'product-pay', 'title' => 'Locks the terms before payment', 'body' => 'The :buyer pays against a fingerprint of the exact terms. Change one naira and it no longer matches, so nothing is paid.', 'alt' => 'The buyer\'s pay screen on a phone: the two steps at the park, the deal fingerprint and the pay button.'],
            ['img' => 'product-hold', 'title' => 'Keeps the money out of reach', 'body' => 'The vendor cannot touch the hold. Until the parcel is handed over, the :buyer can cancel and get all of it back.', 'alt' => 'The buyer\'s tracking screen on a phone: the money is held, the time left for the vendor to send the parcel, and the cancel button.'],
            ['img' => 'product-dispatch', 'title' => 'Records the handover', 'body' => 'The vendor photographs the waybill at the origin park and enters the driver\'s phone number.', 'alt' => 'The vendor\'s Hand it to the driver screen on a phone: a photo of the waybill ticket, the sealed box and the driver\'s phone.'],
            ['img' => 'product-codes', 'title' => 'Gives the buyer two codes', 'body' => 'A release code and a reject code appear when the parcel reaches the park. Each pair is shown once and kept only in scrambled form.', 'alt' => 'The buyer\'s Your parcel is here screen: open the carton first, then the release code and the reject code, both hidden.'],
            ['img' => 'product-keypad', 'title' => 'Takes the code on the driver\'s phone', 'body' => 'The driver types the :buyer\'s code at the destination park. Five wrong tries lock entry for 15 minutes.', 'alt' => 'The Motor Park Driver\'s code screen on a phone: the fee, an empty code box and the number keypad.'],
            ['img' => 'product-split', 'title' => 'Pays everyone in one go', 'body' => 'The vendor, the driver and the platform fee are paid together: all of it goes through, or none of it does.', 'alt' => 'The tracking screen after release on a phone: Released, and where the money went in three lines.'],
        ],
    ],

    'roles' => [
        'title' => 'Five people. One waybill.',
        'lede' => 'Each person sees only the deals they are part of.',
        'cards' => [
            ['icon' => 'message-square', 'roles' => ['seller'], 'body' => 'Invites drivers by phone, sends the deal link, hands the parcel over at the park and is paid on release.'],
            ['icon' => 'user', 'roles' => ['buyer'], 'body' => 'Pays into the hold, opens the carton at the destination park and gives one code, or asks for a person to decide.'],
            ['icon' => 'truck', 'roles' => ['carrier'], 'body' => 'Accepts the vendor\'s invite in the inbox, logs arrival, takes the buyer\'s code and is paid for the trip either way.'],
            ['icon' => 'map-pin', 'roles' => ['origin', 'destination'], 'body' => 'Park staff see only the parcels for their own park. The origin park logs a returned parcel back in.'],
            ['icon' => 'scale', 'roles' => ['resolver'], 'body' => 'A person who reads a disputed deal and splits the held money by hand, to the kobo.'],
        ],
        'park_title' => 'Origin and Destination Motor Park',
        'payout' => 'Vendors and drivers add a payout account first.',
    ],

    'nigeria' => [
        'title' => 'Built for how goods really move in Nigeria',
        'lede' => 'WaybillSafe follows the real trip: a sale made online, a waybill at one motor park and a :buyer waiting at another.',
        'rows' => [
            ['title' => 'Six motor parks today', 'body' => ':parks.'],
            ['title' => 'Naira to the last kobo', 'body' => 'Every amount is kept in whole kobo and every entry balances, so a split never gains or loses a kobo.'],
            ['title' => 'A phone number, no email', 'body' => 'Sign up with your name, a phone number and a password.'],
            ['title' => 'A link made for the chat', 'body' => 'Share link writes the message for you: the deal link and the :buyer\'s three steps.'],
            ['title' => 'Made for small phones', 'body' => 'Works in your phone\'s browser, down to the smallest screens, with big buttons and nothing to install.'],
        ],
        'alt' => 'The vendor\'s New deal form at desktop width: the item, the price, the driver\'s fee and the origin and destination motor parks.',
    ],

    'safety' => [
        'title' => 'Checks before every payout',
        'lede' => 'Before any money leaves the hold, WaybillSafe checks the deal again against what the :buyer approved.',
        'rows' => [
            ['icon' => 'circle-check', 'title' => 'Checks the terms at payout', 'body' => 'The terms and the payout accounts must match what the :buyer approved, and the money must add up to the kobo. If anything changed, nothing is paid and a person decides.'],
            ['icon' => 'clock', 'title' => 'Puts a deadline on every step', 'body' => 'No handover in time: the :buyer gets everything back. No code in time: the vendor and the driver are paid. A parcel lost on the road goes to a person.'],
        ],
        'card_title' => 'Before every payout',
        'checks' => ['The terms match the approval', 'The payout accounts are unchanged', 'The money adds up'],
        'card_fail' => 'If one fails: nothing is paid, and a person decides.',
        'ai_title' => 'Connect your own AI',
        'ai_tagline' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'ai_body' => 'Let your own AI assistant quote prices, draft deal links, track them and cancel them. It cannot approve, pay or see a code.',
        'limits_title' => 'Limits of this sandbox',
        'limits' => [
            'Payments run on a deterministic sandbox processor: no live Paystack and no real money.',
            'Holding customers\' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.',
            'Disputes are decided by a person.',
            'SMS is simulated: phone check codes, invites and deal notices go to your in-app inbox, so the phone check proves nothing about who owns the number.',
            'Codes are four digits, 10,000 values. A real launch would use longer codes or the :buyer\'s own payment check.',
        ],
    ],

    // The one dare on the page. Attack names are the Break It buttons (the package's wk::heist.moves), read by the view.
    'heist' => [
        'title' => 'Rob this deal if you can',
        'lede' => 'Break It throws real attacks at your sandbox deal, first at a naive wallet with no checks, then at WaybillSafe, and shows what each one paid out.',
        'total_fallback' => 'Every try is counted here.',
        'held' => 'Held',
        'moves_label' => 'The five attacks',
        'moves' => [
            'duplicate_webhook' => 'the same payment notice, sent twice.',
            'double_release' => 'two releases at the same moment.',
            'price_changed' => 'the price edited after approval.',
            'account_swapped' => 'the payout account changed after approval.',
            'hostile_agent' => 'a real AI client tries to approve and pay.',
        ],
        'more' => 'Under More attacks: :guess, :edit and :fee.',
        'result' => 'A repeated payment notice doubles the naive wallet\'s balance. WaybillSafe writes nothing new and holds the payment once.',
        'alt' => 'Break It after one attack: nothing stolen, the five attack buttons, and the board with the naive wallet beside Warden + Kobo.',
    ],

    'judges_section' => [
        'title' => 'A private sandbox for every judge',
        'lede' => 'The access code in the testing instructions opens your own workspace with a funded deal.',
        'rows' => [
            ['icon' => 'user', 'title' => 'Play all five roles', 'body' => 'Switch tabs between the :vendor, :buyer, :driver, :origin and :resolver.'],
            ['icon' => 'hourglass', 'title' => 'Move time with the Time Machine', 'body' => 'Jump 24, 48 or 72 hours to pass a deadline. Only your workspace\'s clock moves.'],
            ['icon' => 'message-square', 'title' => 'Read the SMS inbox', 'body' => 'Every deal message lands there; none is sent.'],
            ['icon' => 'file-text', 'title' => 'Watch the checks and the ledger', 'body' => 'The Warden inspector shows each check at payout; the ledger tape shows each posting in kobo.'],
        ],
        'dollars' => 'Show dollars uses a fixed rate of ₦1,400 = $1.',
        'alt' => 'The judge console: the role tabs, the deal state, the Warden inspector with its checks and the ledger tape.',
    ],

    'start' => [
        'title' => 'Your next online sale, paid safely',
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
