<?php

declare(strict_types=1);

// The marketing landing page M0 (R26.1 to R26.3, design 20.8, docs/ui/screens.md). Words only; the layout uses theme tokens.
// :farmer, :mill and :driver are role labels from config/roles.php (RoleLabel::inSentence); :catalog is the sample catalog label.
return [
    'meta_description' => 'InputRun: an AI buying agent drafts a farm-input order from a sample catalog. Only the farmer approves it, and only Warden pays. A sandbox demo.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_how' => 'How it works',
    'nav_built' => 'Built on Warden + Kobo',

    'kicker' => 'Feed orders that wait for the load',
    'title' => 'Buy feed with an AI that cannot pay',
    'lede' => 'Tell the buying agent what you need. It drafts an order from the :catalog. Only you approve it, and only Warden pays.',
    'fact' => 'If the price, the mill or the account changes after you approve, nothing is paid.',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',

    // The hero chat, drawn with the app's own bubble and step line.
    'chat' => [
        'me' => 'I need 10 bags of layer feed, under ₦190,000, brought to my farm in Zaria.',
        'search' => 'Searched :catalog · 3 mills deliver to Zaria',
        'agent_label' => 'Buying agent',
        'agent' => 'The cheapest that delivers to Zaria is Kano Feed Mill. Here\'s the order. Nothing is paid until you approve it.',
        'draft_chip' => 'Draft only',
        'draft_line' => '10 × Layer mash, 25 kg · ₦187,000 with delivery',
    ],

    'new' => [
        'title' => 'What is new: an AI that drafts and cannot pay',
        'one_title' => 'The AI drafts. It cannot pay.',
        'one_body' => 'Your :farmer approval is a fingerprint of the exact order: items, price, :mill and payout account. The fingerprint is checked again at the moment money moves. If the price, the mill or the account changed, nothing is paid and a person looks at it.',
        'one_approved' => 'Approved fingerprint',
        'one_now' => 'Fingerprint at payout',
        'one_same' => 'Same: the payment goes ahead',
        'one_diff' => 'Different: nothing is paid',
        'can_title' => 'Your AI can',
        'cannot_title' => 'Your AI cannot',
        'can' => ['Search the :catalog', 'Draft an order', 'Change or cancel an open draft'],
        'cannot' => ['Approve an order', 'Move money', 'See or enter a code'],
        'two_title' => 'The limit is enforced, not promised',
        'two_body' => 'Your AI can draft. Only you can approve. Only Warden can pay. Three separate guards keep it that way, so a mistake in one does not open the door.',
        'guards' => [
            ['title' => 'A write-time hook', 'body' => 'Blocks any change that lets an AI tool approve, pay or write to the ledger, before the file is saved.'],
            ['title' => 'An architecture test', 'body' => 'Fails the build if any tool code reaches the approval, payment or ledger classes.'],
            ['title' => 'The tool registry', 'body' => 'Only reviewed tools are listed. A new tool is refused until it is reviewed and added.'],
        ],
    ],

    'how' => 'How an order works',
    'steps' => [
        '1' => [
            'title' => 'Ask the agent',
            'body' => 'Tell the agent what feed you need. It searches the :catalog and drafts one order for one :mill.',
            'search' => 'Searched :catalog',
            'result' => '3 mills deliver to Zaria',
            'draft' => 'Draft: 10 × Layer mash, 25 kg',
        ],
        '2' => [
            'title' => 'Approve the exact order',
            'body' => 'You check the order, then approve it. The money goes into hold and the :mill cannot touch it yet.',
            'item' => '10 × Layer mash, 25 kg',
            'delivery' => 'Delivery to your farm gate',
            'total' => 'Total',
            'limit' => 'Limit ₦190,000 · ₦3,000 under',
            'payee' => 'Pays Kano Feed Mill',
            'back' => 'back if rejected',
            'fingerprint' => 'Deal fingerprint',
            'button' => 'Approve this exact order',
        ],
        '3' => [
            'title' => 'Count the bags, then give a code',
            'body' => 'When the load reaches your gate, open the sacks and count. Release pays the :mill ₦182,000 and the :driver ₦5,000. Reject sends the load back and refunds ₦177,000.',
            'heading' => 'Count the bags before you give a code',
            'counted' => 'bags counted',
            'verdict' => 'All 10 bags. Safe to give the release code.',
            'release' => 'Release code',
            'reject' => 'Reject code',
        ],
    ],

    'built' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'InputRun and WaybillSafe are two apps on one skeleton. Kobo keeps the ledger in whole kobo. Warden approves only the exact deal that was agreed. One deal state machine decides every payout.',
        'other' => 'WaybillSafe is the other app: a buyer pays a chat vendor and a motor park driver, and the codes decide the release.',
        'link' => 'Open WaybillSafe',
    ],
];
