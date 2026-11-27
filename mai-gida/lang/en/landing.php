<?php

declare(strict_types=1);

/*
 * The marketing landing, ported from the approved "taste" mock and refined to the app's Tubali look.
 * Plain-copy rule (WebSurfacesTest): no ledger jargon, no hash names, no other product named.
 * Every figure is the worked example ₦1,200,000 rent + ₦120,000 agency fee = ₦1,320,000 held, the same one the app's
 * screens show. Release pays the landlord the rent and the agent the fee; a reject refunds all of it and the agent gets nothing.
 */
return [
    'title' => 'MaiGida: yearly rent escrow for Nigeria',
    'description' => 'Hold yearly rent in Nigeria until the keys fit. The landlord locks their account before you pay, release pays both sides, and a reject refunds everything.',

    'nav' => ['roles' => 'Four roles', 'rules' => 'Rules', 'heist' => 'Heist', 'settle' => 'Handover', 'about' => 'About', 'sandbox' => 'Try the sandbox', 'signup' => 'Create your account', 'signup_short' => 'Sign up'],

    'hero' => [
        'kicker' => 'Kaduna, Abuja and Lagos · Annual rent escrow',
        'title' => 'Yearly rent escrow for Nigeria',
        'lead' => 'Your rent reaches the real landlord. Hold ₦1,320,000 until the keys fit. Release pays both sides together. A reject refunds everything and the agent gets ₦0.',
        'micro' => 'Sandbox preview · no real money moves.',
        'shot_alt' => 'Flat detail screen of the MaiGida app: rent, agency fee and the all-in year-one total',
    ],

    'roles' => [
        'title' => 'Four roles, one rent hold',
        'lead' => 'Each person sees only their own step, in the same app. Screens below are the real app with sandbox data.',
        'items' => [
            'draft' => ['role' => 'Agent', 'name' => 'Drafts the letting', 'body' => 'The fee is checked against the state rule pack as the agent types. An over-cap fee is refused before anyone is asked to approve.', 'alt' => 'New Letting screen where the agent builds the deed'],
            'lock' => ['role' => 'Landlord', 'name' => 'Locks the payout account', 'body' => 'Before the tenant pays anything, the landlord approves the deed and locks the account the rent can be paid to. It cannot change at handover.', 'alt' => 'Verify House screen where the landlord locks the payout account'],
            'deed' => ['role' => 'Tenant', 'name' => 'Reads the deed, funds the hold', 'body' => 'The tenant sees what each side gets in both outcomes, in plain words, and pays by bank transfer. Nothing is charged until they send it.', 'alt' => 'Read the deed screen showing the landlord and agent split'],
            'keypad' => ['role' => 'Agent', 'name' => 'Enters the handover code', 'body' => 'At the flat the tenant gives a single-use code. A release code pays out; a reject code refunds the tenant.', 'alt' => 'Enter Code keypad screen with Release and Reject'],
        ],
    ],

    'rules' => [
        'title' => 'Rule packs and fee caps',
        'lead' => 'Every cap says whether it is state law, a MaiGida platform rule, or a proposed bill.',
        'pick' => 'Choose a state rule pack',
        'check_title' => 'Draft check: 15% agency fee plus caution fee',
        'check_rent' => '₦1,200,000 rent',
        'fee' => 'Agency fee (15%)',
        'caution' => 'Caution and inspection',
        'shot_alt' => 'Check Quote screen of the MaiGida app',
        'shot_caption' => 'Paste any agent quote or listing and see every fee against the state pack.',
        'states' => [
            'kaduna' => ['name' => 'Kaduna', 'status' => 'Platform rule', 'note' => 'The 2018 law sets no agency fee cap. The 10% cap is a MaiGida platform rule, not law.', 'tone' => 'brass', 'badge' => 'Platform rule · not law', 'verdict' => 'Refused: a 15% agency fee is over the 10% cap for Kaduna. That cap is a platform rule, not law.'],
            'abuja' => ['name' => 'FCT Abuja', 'status' => 'Proposed', 'note' => 'The 10% cap is a platform rule. A 12-month advance-rent cap follows a bill that is proposed, not yet law, and is off by default.', 'tone' => 'brass', 'badge' => 'Platform rule · bill proposed', 'verdict' => 'Refused: a 15% agency fee is over the 10% cap for FCT Abuja. That cap is a platform rule, not law.'],
            'lagos' => ['name' => 'Lagos', 'status' => 'Law', 'note' => 'The 10% agent fee cap, the 10% legal fee cap and the ban on unofficial inspection fees are law (Section 32(2)(a), LASRERA). Some prime areas are exempt.', 'tone' => 'stop', 'badge' => 'Law · Lagos', 'verdict' => 'Refused: a 15% agency fee is over the 10% cap, and the caution and inspection fees are not allowed. Both are law in Lagos.'],
        ],
    ],

    'heist' => [
        'title' => 'Rob this deal if you can.',
        'lead' => 'A funded ₦1,320,000 hold sits in the judge sandbox with nine attacks to try: duplicate notices, double releases, swapped accounts, hostile agents, edited deeds. The counter is live.',
        'counter_label' => 'live total across every heist ever tried',
        'pick' => 'Choose an attack',
        'naive' => 'A wallet that only asks "was it approved?"',
        'naive_body' => 'Pays on the first yes. It never checks that the terms are the ones that were approved.',
        'held' => 'MaiGida',
        'held_head' => '₦0 stolen',
        'moves' => ['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Time travel', 'Edit the approved text', 'Add a fee at the door'],
        'attacks' => [
            'swap' => ['label' => 'Account swapped', 'reply' => 'The payee changed after approval. Paid nothing. The rent stays held and a person will decide.'],
            'fee' => ['label' => 'Add a fee at the door', 'reply' => 'A fee was added after approval. Refused. Only a new draft that the landlord approves can change the price.'],
            'edit' => ['label' => 'Edit the approved text', 'reply' => 'The text changed, so it no longer matches what was approved. Paid nothing.'],
            'double' => ['label' => 'Double release', 'reply' => 'One release won. The other was refused.'],
        ],
        'cta' => 'Judges: open the console',
    ],

    'settle' => [
        'title' => 'How every rent hold settles',
        'steps' => [
            ['n' => '1', 'name' => 'Landlord locks the account', 'body' => 'Before the tenant pays a naira, the landlord confirms the account and locks it to the deed. The agent cannot change who the rent goes to.', 'chip' => 'Payout locked'],
            ['n' => '2', 'name' => 'Release pays both sides together', 'body' => 'When the keys fit, the tenant gives the release code. The hold pays the landlord the rent and the agent the fee in one step.', 'chip' => 'Landlord ₦1,200,000 · Agent ₦120,000'],
            ['n' => '3', 'name' => 'Reject pays the agent nothing', 'body' => 'If the flat fails at handover, the reject code refunds all ₦1,320,000 to the tenant. The agent gets ₦0 and so does the landlord.', 'chip' => 'Tenant ₦1,320,000 · Agent ₦0'],
        ],
        'note' => 'If the two sides disagree, a person decides the dispute, never the software.',
    ],

    'sandbox' => [
        'title' => 'Start a letting in the judge sandbox',
        'lead' => 'Enter the shared judge access code and get your own workspace with a sample letting. Sandbox money only: this runs on a deterministic test processor, so no real money moves and no live payment provider is called.',
        'cta' => 'Try the sandbox',
        'signup' => 'Create your account',
        'sms' => 'Phone codes and notices are simulated and written to your in-app inbox. No real message is sent.',
        'custody' => 'This is a ledger and approval-gate package, not a deposit holder. Holding customer rent in production needs a CBN-licensed bank or trustee partner.',
    ],
];
