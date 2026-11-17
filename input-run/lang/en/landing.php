<?php

declare(strict_types=1);

// The marketing landing page M0 (R26.1 to R26.3, design 20.8, docs/ui/screens.md). Words only; the layout uses theme tokens.
// :farmer, :mill, :driver and :agent are role labels from config/roles.php (RoleLabel::inSentence); :catalog is the sample catalog label.
// Structure: the order (the product itself), the rule, the farm gate, the package line. It is deliberately not a grid of cards.
return [
    'meta_description' => 'InputRun: an AI buying agent drafts a farm-input order from a sample catalog. Only the farmer approves it, and only Warden pays. A sandbox demo.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_rule' => 'The rule',
    'nav_gate' => 'At the farm gate',

    'kicker' => 'Feed orders that wait for the load',
    'title' => 'Buy feed with an AI that cannot pay',
    'lede' => 'Tell the buying agent what you need. It drafts an order from the :catalog. Only you approve it, and only Warden pays.',
    'fact' => 'If the price, the mill or the account changes after you approve, nothing is paid.',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',

    // The hero: one conversation, ending in the exact-order approval card.
    'thread_label' => 'An example order, from the farmer\'s request to the approval card',
    'chat' => [
        'me' => 'I need 10 bags of layer feed, under ₦190,000, brought to my farm in Zaria.',
        'search' => 'Searched :catalog · 3 mills deliver to Zaria',
        'agent_label' => ':agent',
        'agent' => 'The cheapest that delivers to Zaria is Kano Feed Mill. Here\'s the order. Nothing is paid until you approve it.',
    ],
    'approve' => [
        'heading' => 'Order drafted by the :agent',
        'draft_chip' => 'Draft only',
        'prices' => 'Prices from the :catalog',
        'item' => '10 × Layer mash, 25 kg',
        'delivery' => 'Delivery to your farm gate',
        'total' => 'Total',
        'limit' => 'Limit ₦190,000 · ₦3,000 under',
        'payee' => 'Pays Kano Feed Mill',
        'fingerprint' => 'Deal fingerprint',
        'button' => 'Approve this exact order',
        'only' => 'Only the :farmer can press this. The agent has no button.',
    ],

    // The rule, said once.
    'rule' => [
        'title' => 'The AI drafts. It cannot pay.',
        'body' => 'Your :farmer approval is a fingerprint of the exact order: items, price, :mill and payout account. The fingerprint is checked again at the moment money moves. If the price, the mill or the account changed, nothing is paid and a person looks at it.',
        'can' => 'Your AI can search the :catalog, draft an order, and change or cancel an open draft. It cannot approve an order, move money, or see or enter a code.',
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'guards_title' => 'The limit is enforced, not promised',
        'guards_lead' => 'Three separate guards keep it that way, so a mistake in one does not open the door.',
        'guards' => [
            ['title' => 'A write-time hook', 'body' => 'blocks any change that lets an AI tool approve, pay or write to the ledger, before the file is saved.'],
            ['title' => 'An architecture test', 'body' => 'fails the build if any tool code reaches the approval, payment or ledger classes.'],
            ['title' => 'The tool registry', 'body' => 'lists only reviewed tools. A new tool is refused until it is reviewed and added.'],
        ],
    ],

    // The farm gate, one short sequence.
    'gate' => [
        'title' => 'Count the bags, then give a code',
        'lede' => 'When the load reaches your gate, open the sacks before you say anything.',
        'steps' => [
            ['title' => 'Count', 'body' => 'Count every bag against the order. 10 bags ordered, 10 bags counted.'],
            ['title' => 'Give a code', 'body' => 'All there: give the release code. Short, wrong or damaged: give the reject code.'],
        ],
        'release' => 'Release code',
        'reject' => 'Reject code',
        'outcome' => 'Release pays the :mill ₦182,000 and the :driver ₦5,000. Reject sends the load back and refunds ₦177,000.',
    ],

    'package' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'InputRun is built on Warden + Kobo, an open-source package. Kobo keeps the ledger in whole kobo. Warden approves only the exact order that was agreed. One deal state machine decides every payout.',
    ],
];
