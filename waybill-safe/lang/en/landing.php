<?php

declare(strict_types=1);

/*
 * Landing v4 (21 Nov 2026): docs/ui/landing-v4/waybill-safe-copy.md, from the owner's line-by-line review of v3. Order: hero ->
 * promises -> how -> money -> product -> roles -> nigeria -> safety -> rob -> judges -> start (the close, joined to the footer).
 * The product is marketed to online vendors, buyers and drivers; judge words live only in `judges_section` and the heist.
 * No deadline duration is typed here: each deal carries its own windows (deal-deadlines D5.1). Amounts appear once, in `money.example`,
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
        'phone_alt' => 'The buyer\'s pay screen on a phone: the waybill with the item, the two parks, the price, the driver\'s fee, the total and the pay button.',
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
        'lede' => 'Every step has a deadline. The vendor sets a delivery window the buyer agrees to before paying.',
        'steps' => [
            ['title' => 'Send a deal link', 'body' => 'The vendor sets the price, the driver\'s fee and the two parks, then sends one link.'],
            ['title' => 'Pay into the hold', 'body' => 'The :buyer checks the exact terms and pays. No handover in time? All of it goes back.'],
            ['title' => 'Hand it to the driver', 'body' => 'The vendor photographs the waybill and names the driver at the origin park.'],
            ['title' => 'Open the carton, then give a code', 'body' => 'Release pays the vendor (less a 1.5% platform fee) and the driver. Reject sends it back: the driver is paid for the trip there and back, and the :buyer gets the rest.'],
        ],
        'rule_link' => 'Read the return-fee rule',
        // The one worked example on the page, the last step's picture. Amounts are the sample deal of config/escrow.php.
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
        'see' => 'See the screen',
        'cards' => [
            ['img' => 'product-pay', 'title' => 'Locks the terms', 'body' => 'The :buyer pays against a fingerprint of the exact terms. Change one naira and nothing is paid.', 'alt' => 'The buyer\'s pay screen on a phone: the waybill, the price, the driver\'s fee, the total and the pay button.'],
            ['img' => 'product-codes', 'title' => 'Gives the buyer two codes', 'body' => 'A release code and a reject code appear when the parcel reaches the park, shown once and stored scrambled.', 'alt' => 'The buyer\'s Your parcel is here screen: open the carton first, then the release code and the reject code, both hidden.'],
            ['img' => 'product-split', 'title' => 'Pays everyone in one go', 'body' => 'The vendor, the driver and the platform fee are paid together: all of it goes through, or none of it does.', 'alt' => 'The tracking screen after release on a phone: Released, and where the money went in three lines.'],
        ],
    ],

    // A strip of three facts under the promises (owner, 21 Nov).
    'strip' => [
        'title' => 'Built for how goods move in Nigeria',
        'facts' => [
            ['title' => 'Six motor parks today', 'body' => ':parks.'],
            ['title' => 'A phone number, no email', 'body' => 'Sign up with your name, a phone number and a password.'],
            ['title' => 'Made for small phones', 'body' => 'Nothing to install; big buttons in your phone\'s browser.'],
        ],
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

    'judges_line' => 'Judges get a private sandbox: a funded deal, all five roles, a Time Machine and the ledger.',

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
