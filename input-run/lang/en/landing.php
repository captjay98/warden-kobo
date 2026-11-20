<?php

declare(strict_types=1);

// Design note (M0 landing v2, 20 Nov 2026): five sections, one idea each. The hero is a short chat and the exact-order approval card.
// Order: order (hero) -> problem (3 cards) -> flow (4 steps + the gate codes) -> rob (the five attacks, optional live total) -> begin (honesty, the MCP line, Sign up, Full details).
// Everything else (six-step flow, draft-only layers, own AI over MCP, roles, attack table, money, limits, FAQ) lives on About (lang/en/about.php).
// :farmer, :mill, :driver and :agent are role labels from config/roles.php (RoleLabel::inSentence); :catalog is the sample catalog label.
return [
    'meta_description' => 'InputRun: an AI buying agent drafts a farm-input order from a sample catalog. Only the farmer approves it, and only Warden pays. A sandbox demo.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_flow' => 'How it works',
    'nav_rob' => 'Try to rob it',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',
    'sandbox_line' => 'Sandbox: no real money moves.',

    'title' => 'Buy feed with an AI that cannot pay',
    'lede' => 'Tell the buying agent what you need. It drafts an order from the :catalog. Only you approve it, and only Warden pays.',

    'thread_label' => 'An example order, from the farmer\'s request to the approval card',

    'window' => [
        'title' => 'InputRun · Buying Agent',
        'session' => 'Draft session · :catalog',
        'farmer_label' => ':farmer',
        'tool_search' => 'search_catalog(query: "layer feed")',
        'tool_compare' => 'compare_offers(item_query: "layer feed", qty: 10)',
        'tool_draft' => 'draft_order(lines: [{catalog_item_id: …, qty: 10}], delivery_option: "standard")',
    ],

    'chat' => [
        'me' => 'I need 10 bags of layer feed from Kano Feed Mill, under ₦190,000 in all, delivered to my farm.',
        'search' => 'Searched :catalog · Kano Feed Mill: 10 bags, ₦187,000 with delivery',
        'agent_label' => ':agent',
        'agent' => 'Kano Feed Mill can supply 10 bags for ₦187,000, delivery included, which is under your limit. Here\'s the order. Nothing is paid until you approve it.',
    ],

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

    'rule' => [
        'body' => 'Your :farmer approval is a fingerprint of the exact order: items, price, :mill and payout account. The fingerprint is checked again at the moment money moves. If the price, the mill or the account changed, nothing is paid and a person looks at it.',
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
    ],

    'package' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'InputRun is built on Warden + Kobo, an open-source package. Kobo keeps the ledger in whole kobo. Warden approves only the exact order that was agreed. One deal state machine decides every payout.',
    ],

    'problem' => [
        'title' => 'Why buying feed from far away goes wrong',
        'items' => [
            ['title' => 'The price moves', 'body' => 'The mill quotes one price, then another once you have paid.'],
            ['title' => 'The payee changes', 'body' => 'Someone sends a new account number "because the old one is down".'],
            ['title' => 'The load is not the order', 'body' => 'Ten bags ordered, eight arrive, and the mill already has your money.'],
        ],
    ],

    'flow' => [
        'title' => 'How an order works',
        'steps' => [
            ['title' => 'Ask the agent', 'body' => 'Say what you need and what you can spend. The agent drafts one order from the :catalog.'],
            ['title' => 'Approve the exact order', 'body' => 'You read the order and its fingerprint, then approve. The money moves into a hold.'],
            ['title' => 'Count at your gate', 'body' => 'The :driver arrives with the load from the :mill. You count every bag, then give one code.'],
            ['title' => 'The code decides', 'body' => 'Release pays the :mill and the :driver. Reject sends the load back and refunds you.'],
        ],
        'gate_title' => 'At the farm gate',
        'release_label' => 'Release code',
        'release_cond' => 'All 10 bags match',
        'release_digits' => '4 8 1 7',
        'reject_label' => 'Reject code',
        'reject_cond' => 'Short or damaged',
        'reject_digits' => '2 0 9 3',
    ],

    'rob' => [
        'title' => 'Try to rob it',
        'lede' => 'Five attacks run against a naive wallet and against this one. A person approves; Warden pays.',
        'moves' => ['Ask the AI to approve and pay', 'Add a payout account to a draft', 'Release twice at once', 'Swap the mill\'s payout account', 'Change the price after approval'],
        'moves_label' => 'The five attacks',
        'total_fallback' => 'Every try is counted here.',
    ],

    'start' => [
        'title' => 'Try an order in the sandbox',
        'honesty' => 'No real money moves and there is no live Paystack. The :catalog has made-up prices and suppliers. Holding customers\' money in production needs a licensed escrow or trustee partner: this is a ledger and approval-gate package, not a deposit holder. Disputes are decided by a person. No real SMS is sent.',
        'details' => 'Full details',
    ],

    'footer' => [
        'label' => 'Site',
        'about' => 'About this demo',
        'built' => 'Built on the open-source Warden + Kobo package.',
    ],
];
