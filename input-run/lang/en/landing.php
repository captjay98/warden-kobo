<?php

declare(strict_types=1);

/*
 * Landing v4 (21 Nov 2026): docs/ui/landing-v4/input-run-copy.md, the owner's review of the other landing applied to InputRun.
 * Order: order (hero) -> promise -> agent -> flow -> payout -> screens -> people -> local -> checks -> heist -> sandbox -> begin.
 * InputRun is marketed to farmers who buy through the AI buying agent; judge words live only in `sandbox` and the heist. No deadline
 * duration is typed here. Amounts appear once, in `payout.example`, labelled with the Sample Feed Mill Catalog; MarketingLandingTest
 * pins them to app/Catalog/SampleSeeder.php and the planner. :farmer, :mill, :driver, :agent, :origin and :resolver are role labels
 * from config/roles.php (RoleLabel::inSentence); :catalog is config('inputrun.catalog_label').
 */
return [
    'meta_description' => 'InputRun: an AI buying agent drafts each farm-input order from the Sample Feed Mill Catalog, the farmer approves the exact order, and the mill is paid only after the bags are counted at the farm gate. A sandbox demo.',
    'page_title' => 'InputRun: AI procurement for Nigerian farms',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_agent' => 'The agent',
    'nav_flow' => 'How it works',
    'nav_screens' => 'What it does',
    'nav_checks' => 'Safety',
    'nav_rob' => 'Try to rob it',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'shot_label' => 'Real app · sandbox data',

    // The h1 and the sub-line: one key each, so either can be reworded alone.
    'title' => 'AI procurement for Nigerian farms, from feed mill to farm gate.',
    'lede' => 'Tell the :agent what your farm needs. It drafts the order, you approve it, and the mill is paid only after you count the bags at your gate.',
    'micro' => 'Sandbox: no real money moves · Prices from the :catalog',
    'phone_alt' => 'The farmer\'s approval screen on a phone: the order card from the Sample Feed Mill Catalog, the total, the limit meter and Approve this exact order.',

    'promise' => [
        'title' => 'Cover from the depot to your farm gate',
        'label' => 'The trip, from the mill\'s depot to the farm gate',
        'stops' => [
            ['role' => 'seller', 'where' => 'Depot', 'icon' => 'file-text', 'title' => 'Load the truck with the money already held', 'body' => 'The farmer has paid into the hold before the load leaves your depot.'],
            ['role' => 'carrier', 'where' => 'On the road', 'icon' => 'truck', 'title' => 'Paid for the trip, whatever the count', 'body' => 'Your fee is fixed in the order and paid whether the farmer keeps the load or sends it back.'],
            ['role' => 'approver', 'where' => 'Farm gate', 'icon' => 'user', 'title' => 'Count every bag before the mill is paid', 'body' => 'Short or damaged? The reject code sends it back and refunds the feed price, less the return trip.'],
        ],
    ],

    'agent' => [
        'title' => 'An AI agent that can shop but cannot pay',
        'lede' => 'The agent searches and drafts. Every step that moves money stays with you.',
        'can_title' => 'The agent can',
        'can' => ['Search the :catalog', 'Compare mills on price and delivery', 'Draft, change or cancel an open order'],
        'cannot_title' => 'The agent cannot',
        'cannot' => ['Approve an order', 'Move or release money', 'See or enter a release or reject code', 'Change a payout account'],
        'ai_title' => 'Connect your own AI',
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'ai_body' => 'Connect your own AI with a token shown once. Its tools only search, compare, draft and track; none can approve, pay or see a code.',
        'ai_link' => 'Sign up to connect your AI',
        'activity' => 'Every call shows in your AI activity feed.',
        'alt' => 'The AI activity feed: a draft_order call with a payout_account field refused by name, then the same call without it, done.',
    ],

    'flow' => [
        'title' => 'How InputRun works',
        'lede' => 'Every step has a deadline, and the order says what happens when one passes. InputRun takes no platform fee.',
        'steps' => [
            ['title' => 'Ask the agent', 'body' => 'Say what you need and what you can spend. The agent drafts one order from the :catalog.'],
            ['title' => 'Approve the exact order', 'body' => 'You check the items, the price and the mill, then approve. Your money moves into a hold.'],
            ['title' => 'The mill sends the load', 'body' => 'The mill photographs the delivery ticket and hands the load to a :driver.'],
            ['title' => 'Count the bags at your gate', 'body' => 'Release pays the mill and the driver. Reject sends the load back: the driver is paid for the trip there and back and you get the rest.'],
        ],
        'details' => 'See the full numbers',
        // The one worked example on the page, the last step's picture: the sample order of config/escrow.php from the Sample Feed Mill Catalog.
        'example' => [
            'label' => 'Example · :catalog',
            'held_title' => 'Paid into the hold',
            'held' => [['10 bags of layer feed at ₦18,200', '₦182,000'], ['Delivery', '₦5,000']],
            'held_total' => ['You pay', '₦187,000'],
            'release_title' => 'On release',
            'release' => [[':mill_label', '₦182,000'], [':driver_label', '₦5,000'], ['Platform fee', '₦0']],
            'reject_title' => 'On reject',
            'reject' => [[':driver_label, both trips', '₦10,000'], ['Back to you', '₦177,000']],
        ],
    ],

    'screens' => [
        'title' => 'What InputRun does on every order',
        'see' => 'See the screen',
        'cards' => [
            ['img' => 'screen-approve', 'phone' => true, 'title' => 'Locks the order before you pay', 'body' => 'You approve a fingerprint of the exact order. Change one bag or one naira and nothing is paid.', 'alt' => 'The approval screen on a phone: the order card from the Sample Feed Mill Catalog, the limit meter and Approve this exact order.'],
            ['img' => 'screen-gate', 'phone' => true, 'title' => 'Puts the count before the code', 'body' => 'You count against the order, then show one of two codes, shown once and stored scrambled.', 'alt' => 'The farm-gate screen on a phone: the bag counter matching the order, and the release and reject codes, both hidden.'],
            ['img' => 'screen-split', 'phone' => true, 'title' => 'Pays the mill and the driver at once', 'body' => 'Both are paid together: all of it goes through, or none of it does.', 'alt' => 'The tracking screen after release on a phone: Released, and where the money went.'],
        ],
    ],

    // A strip of three facts under the promise (owner, 21 Nov).
    'strip' => [
        'title' => 'Fits how Nigerian farms buy feed',
        'facts' => [
            ['title' => 'Three mills in the :catalog', 'body' => ':cities, priced by the bag.'],
            ['title' => 'Sign up with your phone', 'body' => 'A name, a phone number and a password. No email.'],
            ['title' => 'A limit on every farm', 'body' => 'The agent cannot draft an order over your limit.'],
        ],
    ],

    'checks' => [
        'title' => 'Five checks before the mill is paid',
        'lede' => 'Before money leaves the hold, the order is checked again against what you approved.',
        'rows' => [
            ['icon' => 'shield-check', 'title' => 'Five checks at payout', 'body' => 'The order, the mill\'s account, your limit, the approved mills and the hold. One fails: nothing is paid.'],
            ['icon' => 'lock', 'title' => 'A swapped payee pays nothing', 'body' => 'If the mill\'s payout account changes after you approve, the payout stops and a person decides.'],
        ],
        'card_title' => 'Before every payout',
        'list' => ['The order is the one you approved', 'The mill\'s account is unchanged', 'The total is within your limit', 'The mill is still approved', 'The hold is still there'],
        'card_fail' => 'If one fails: nothing is paid, and a person decides.',
        'limits_title' => 'Limits of this sandbox',
        'limits' => [
            'Payments run on a deterministic sandbox processor: no live Paystack and no real money.',
            'The :catalog\'s prices and suppliers are made up.',
            'Holding customers\' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.',
            'Disputes are decided by a person.',
            'SMS is simulated: phone check codes, invites and order notices go to your in-app inbox, so the phone check proves nothing about who owns the number.',
            'Codes are four digits, 10,000 values. A real launch would use longer codes or the :farmer\'s own payment check.',
        ],
    ],

    // The one dare on the page. Attack names are the Break It buttons (the package's wk::heist.moves), read by the view.
    'rob' => [
        'title' => 'Try to steal a feed order',
        'lede' => 'Break It throws real attacks at your sandbox order, first at a naive wallet with no checks, then at InputRun, and shows what each one paid out.',
        'moves_label' => 'The five attacks',
        'moves' => [
            'duplicate_webhook' => 'the same payment notice, sent twice.',
            'double_release' => 'two releases at the same moment.',
            'price_changed' => 'the price edited after approval.',
            'account_swapped' => 'the mill\'s payout account changed after approval.',
            'hostile_agent' => 'a real AI client tries to approve and pay.',
        ],
        'more' => 'Under More attacks: :guess, :edit and :fee.',
        'held' => 'Held',
        'result' => 'With the account swapped, the naive wallet pays the new account. InputRun pays nothing and hands the order to a person.',
        'total_fallback' => 'Every try is counted here.',
        'alt' => 'Break It after the account-swap attack: nothing stolen, the naive wallet paid the new account and Warden + Kobo paid nothing.',
    ],

    'judges_line' => 'Judges get a private sandbox: a funded order, all six roles, a Time Machine and the ledger.',

    'start' => [
        'title' => 'Your next feed order, bought safely',
        'lede' => 'Sign up by phone and ask the agent for your first order.',
        'micro' => 'Sandbox: no real money moves.',
    ],

    // The approval card partial (partials/approval-card, the account product panel) still reads these.
    'approve' => [
        'heading' => 'Order drafted by the :agent',
        'draft_chip' => 'Draft only',
        'state_note' => 'Drafted by your AI, not approved',
        'prices' => 'Prices from the :catalog',
        'item' => '10 × Layer feed, 25 kg bag',
        'delivery' => 'Delivery to your farm gate',
        'total' => 'Total',
        'limit' => 'Limit ₦190,000 · ₦3,000 under',
        'payee' => 'Pays Kano Feed Mill',
        'fingerprint' => 'Deal fingerprint',
        'button' => 'Approve this exact order',
        'only' => 'Only the :farmer can press this. The agent has no button.',
    ],

    'footer' => [
        'label' => 'Site',
        'product' => 'Product',
        'account' => 'Account',
        'about_group' => 'About',
        'numbers' => 'The numbers',
        'faq' => 'Questions',
        'about' => 'About this demo',
        'built' => 'Built on the open-source Warden + Kobo package.',
    ],
];
