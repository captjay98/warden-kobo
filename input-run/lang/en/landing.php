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
    'phone_alt' => 'The farmer\'s chat with the AI buying agent on a phone: the request, the agent\'s search of the catalog, its reply and the drafted order marked Draft only: not paid.',

    'promise' => [
        'title' => 'Cover from the depot to your farm gate',
        'label' => 'The trip, from the mill\'s depot to the farm gate',
        'stops' => [
            ['role' => 'seller', 'where' => 'Depot', 'icon' => 'file-text', 'title' => 'Load the truck with the money already held', 'body' => 'The farmer has paid into the hold before the load leaves your depot.'],
            ['role' => 'carrier', 'where' => 'On the road', 'icon' => 'truck', 'title' => 'Paid for the trip, whatever the count', 'body' => 'Your fee is fixed in the order and paid whether the farmer keeps the load or sends it back.'],
            ['role' => 'approver', 'where' => 'Farm gate', 'icon' => 'user', 'title' => 'Count every bag before the mill is paid', 'body' => 'Short or damaged? The reject code sends the load back and refunds the feed price, less the return trip.'],
        ],
    ],

    'agent' => [
        'title' => 'An AI agent that can shop but cannot pay',
        'lede' => 'The agent does the searching and the paperwork. Every step that moves money stays with you.',
        'can_title' => 'The agent can',
        'can' => ['Search the :catalog', 'Compare mills on price and delivery', 'Draft, change or cancel an open order'],
        'cannot_title' => 'The agent cannot',
        'cannot' => ['Approve an order', 'Move or release money', 'See or enter a release or reject code', 'Change a payout account'],
        'activity' => 'Every call shows in your AI activity feed. Ask it to add a payout account and the call is refused by name.',
        'alt' => 'The AI activity feed: a draft_order call with a payout_account field refused by name, then the same call without it, done.',
    ],

    'flow' => [
        'title' => 'How InputRun works',
        'lede' => 'Four steps from your request to the farm gate. Every step has a deadline, and the order says what happens when one passes.',
        'steps' => [
            ['title' => 'Ask the agent', 'body' => 'Say what you need and what you can spend. The agent compares mills in the :catalog and drafts one order.'],
            ['title' => 'Approve the exact order', 'body' => 'You check the items, the price and the mill, then approve. Your money moves into a hold.'],
            ['title' => 'The mill sends the load', 'body' => 'The mill photographs the delivery ticket and hands the load to a :driver.'],
            ['title' => 'Count the bags at your gate', 'body' => 'With the driver there, you count every bag and give one code: release to pay, reject to send it back.'],
        ],
    ],

    'payout' => [
        'title' => 'What you pay and who gets it',
        'lede' => 'You pay the feed price plus the mill\'s delivery fee. InputRun takes no platform fee.',
        'outcomes' => [
            ['icon' => 'circle-check', 'title' => 'On release', 'body' => 'The mill gets the full feed price and the driver gets the delivery fee.'],
            ['icon' => 'x', 'title' => 'On reject', 'body' => 'The driver is paid for the trip there and back, from the hold. You get the rest of the feed price back once the load is at the mill\'s depot.'],
            ['icon' => 'clock', 'title' => 'On cancel', 'body' => 'Before the load leaves, you can cancel and get everything back.'],
        ],
        'details' => 'See the full numbers',
        // The one worked example on the page: the sample order of config/escrow.php from the Sample Feed Mill Catalog.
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
        'title' => 'InputRun from approval to payout',
        'cards' => [
            ['img' => 'screen-approve', 'phone' => true, 'title' => 'Locks the order before you pay', 'body' => 'You approve a fingerprint of the exact order. Change one bag or one naira and it no longer matches, so nothing is paid.', 'alt' => 'The approval screen on a phone: the order card from the Sample Feed Mill Catalog, the limit meter, the two steps at the farm gate, the deal fingerprint and Approve this exact order.'],
            ['img' => 'screen-hold', 'phone' => true, 'title' => 'Holds the money where the mill cannot reach it', 'body' => 'Until the load leaves, you can cancel and get all of it back.', 'alt' => 'The farmer\'s tracking screen on a phone: the money is held, the time left for the mill to send the load, and the cancel button.'],
            ['img' => 'screen-dispatch', 'phone' => true, 'title' => 'Records the dispatch', 'body' => 'The mill photographs the delivery ticket and enters the driver\'s phone number.', 'alt' => 'The mill\'s Hand it to the driver screen on a phone: the delivery-ticket photo chosen, the sealed box ticked, the driver\'s phone and Record dispatch.'],
            ['img' => 'screen-gate', 'phone' => true, 'title' => 'Puts the count before the code', 'body' => 'You count against the order, then show one of two codes. Each pair is shown once and kept only in scrambled form.', 'alt' => 'The farm-gate screen on a phone: the bag counter matching the order, and the release and reject codes, both hidden.'],
            ['img' => 'screen-split', 'phone' => true, 'title' => 'Pays the mill and the driver at once', 'body' => 'Both are paid together: all of it goes through, or none of it does.', 'alt' => 'The tracking screen after release on a phone: Released, and where the money went.'],
        ],
    ],

    'people' => [
        'title' => 'Six roles on every order',
        'lede' => 'Each person sees only the orders they are part of.',
        'cards' => [
            ['icon' => 'search', 'roles' => ['proposer'], 'body' => 'Searches, compares and drafts. It holds no money and has no approve button.'],
            ['icon' => 'user', 'roles' => ['approver', 'destination'], 'body' => 'Signs up by phone, approves the exact order and gives one code at the gate.'],
            ['icon' => 'file-text', 'roles' => ['seller'], 'body' => 'Set up by the platform for one mill in the catalog. Invites drivers and records each dispatch.'],
            ['icon' => 'truck', 'roles' => ['carrier'], 'body' => 'Accepts the mill\'s invite in the inbox, takes the farmer\'s code and is paid for the trip either way.'],
            ['icon' => 'lock', 'roles' => ['origin'], 'body' => 'Logs a rejected load back in before the farmer\'s refund.'],
            ['icon' => 'shield-check', 'roles' => ['resolver'], 'body' => 'A person who reads a disputed order and splits the held money by hand, to the kobo.'],
        ],
        'payout' => 'Mills and drivers add a payout account first.',
    ],

    'local' => [
        'title' => 'Fits how Nigerian farms buy feed',
        'lede' => 'InputRun prices by the bag, adds the mill\'s delivery fee and holds the money while the truck is on the road.',
        'rows' => [
            ['title' => 'Three mills in the :catalog', 'body' => ':cities, with layer, broiler and fish feed and maize bran, each priced by the bag.'],
            ['title' => 'A spending limit on every farm', 'body' => 'The agent cannot draft an order over your limit, and the limit is checked again before any payout.'],
            ['title' => 'Sign up with your phone', 'body' => 'Sign up with your name, a phone number and a password. No email.'],
            ['title' => 'Light or dark, on any phone', 'body' => 'Works in your phone\'s browser, down to the smallest screens, in light or dark, with nothing to install.'],
        ],
        'catalog_foot' => 'Each mill adds its own delivery fee to the order.',
    ],

    'checks' => [
        'title' => 'Five checks before the mill is paid',
        'lede' => 'Before any money leaves the hold, InputRun checks the order again against what you approved.',
        'rows' => [
            ['icon' => 'shield-check', 'title' => 'Five checks at payout', 'body' => 'The order, the mill\'s account, your limit, the approved mills and the hold. If one fails, nothing is paid and a person decides.'],
            ['icon' => 'lock', 'title' => 'A swapped payee pays nothing', 'body' => 'If the mill\'s payout account changes after you approve, the payout stops and a person sees both accounts side by side.'],
            ['icon' => 'clock', 'title' => 'A clock on every step', 'body' => 'No dispatch in time: you get everything back. No code in time: the mill and the driver are paid. A load lost on the road goes to a person.'],
        ],
        'card_title' => 'Before every payout',
        'list' => ['The order is the one you approved', 'The mill\'s account is unchanged', 'The total is within your limit', 'The mill is still approved', 'The hold is still there'],
        'card_fail' => 'If one fails: nothing is paid, and a person decides.',
        'ai_title' => 'Connect your own AI',
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'ai_body' => 'Connect your own AI assistant with a token that is shown once. It gets eight draft-only tools to search, compare, draft and track orders, and none of them can approve, pay or see a code.',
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

    'sandbox' => [
        'title' => 'Your own sandbox, with a funded order',
        'lede' => 'The access code in the testing instructions opens your own workspace with a funded order.',
        'rows' => [
            ['icon' => 'user', 'title' => 'Play all six roles', 'body' => 'Switch tabs between the :agent, :farmer, :mill, :driver, :origin and :resolver.'],
            ['icon' => 'hourglass', 'title' => 'Move time with the Time Machine', 'body' => 'Jump 24, 48 or 72 hours to pass a deadline. Only your workspace\'s clock moves.'],
            ['icon' => 'message-square', 'title' => 'Read the SMS inbox', 'body' => 'Every order message lands there; none is sent.'],
            ['icon' => 'file-text', 'title' => 'Watch the checks and the ledger', 'body' => 'The Warden inspector shows each check at payout; the ledger tape shows each posting in kobo.'],
        ],
        'dollars' => 'Show dollars uses a fixed rate of ₦1,400 = $1.',
        'alt' => 'The judge console after release: the role tabs, the deal state, the timeline, the Warden inspector and the ledger tape.',
    ],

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
        'about' => 'About this demo',
        'built' => 'Built on the open-source Warden + Kobo package.',
    ],
];
