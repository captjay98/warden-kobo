<?php

declare(strict_types=1);

// Design note (M0 editorial redesign):
// Concept: Clean, quiet, utilitarian editorial page for farmers with ten seconds and developers building draft-only AI.
// Layout: Full-bleed alternating surfaces, up to 1360px container (32px gutters from 1280px, 24px at tablet, 16px mobile), slim 88px left chapter rail (01-08) on desktop.
// Header: Sticky compact top bar with wordmark, 5 section anchors, Sign in, primary Sign up, and 44px theme toggle; subtle border/elevation on scroll.
// Chapter headers: Monospace chapter index (01-08), uppercase eyebrow, large Hanken Grotesk headline, 1px hairline, one-line standfirst.
// Hero (#order): 5fr/7fr split with a real HTML/CSS app window (phone frame on mobile) showing farmer message, search_catalog & draft_order tool calls, agent reply, and drafted order card.
// Section order: order -> distance (01) -> flow (02, with gate code slips) -> drafts-only (03, with F5 blocked-account visual) -> own-ai (04, MCP terminal) -> people (05) -> break-it (06) -> numbers (07, 3-col kobo ledger) -> honest (08) -> questions -> begin -> package.
// :farmer, :mill, :driver and :agent are role labels from config/roles.php (RoleLabel::inSentence); :catalog is the sample catalog label.
return [
    'meta_description' => 'InputRun: an AI buying agent drafts a farm-input order from a sample catalog. Only the farmer approves it, and only Warden pays. A sandbox demo.',
    'skip' => 'Skip to the page',
    'nav_label' => 'Main',
    'nav_rule' => 'The rule',
    'nav_flow' => 'How it works',
    'nav_ai' => 'Your own AI',
    'nav_people' => 'Who sees what',
    'nav_faq' => 'Questions',

    'kicker' => 'Feed orders that wait for the load',
    'title' => 'Buy feed with an AI that cannot pay',
    'lede' => 'Tell the buying agent what you need. It drafts an order from the :catalog. Only you approve it, and only Warden pays.',
    'fact' => 'If the price, the mill or the account changes after you approve, nothing is paid.',
    'sign_up' => 'Sign up',
    'sign_in' => 'Sign in',
    'judges' => 'Judges: try the sandbox',
    'sandbox' => 'Sandbox',
    'no_money' => 'No real money moves',
    'why' => [
        ['title' => 'The AI drafts, it never pays', 'body' => 'The buying agent has no approve or pay tool. It can only prepare an order.'],
        ['title' => 'You approve the exact order', 'body' => 'Approval is tied to a fingerprint of the items, the price, the mill and its account.'],
        ['title' => 'Money waits for the load', 'body' => 'It stays in a hold until you count the bags at your gate and give a code.'],
    ],

    // The hero: one conversation, ending in the exact-order approval card.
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

    // Two lines of the rule, used inside the drafts-only section.
    'rule' => [
        'body' => 'Your :farmer approval is a fingerprint of the exact order: items, price, :mill and payout account. The fingerprint is checked again at the moment money moves. If the price, the mill or the account changed, nothing is paid and a person looks at it.',
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
    ],

    // The problem: three things that go wrong when you buy feed from far away.
    'problem' => [
        'chapter' => '01',
        'eyebrow' => 'The problem',
        'title' => 'Buying feed from far away goes wrong in three quiet ways',
        'lede' => 'You send money first and trust that the right thing arrives. These are the places that trust breaks.',
        'items' => [
            ['title' => 'The price moves', 'body' => 'The mill quotes one price, then another by the time the order is confirmed. You find out after you have paid.'],
            ['title' => 'The payee changes', 'body' => 'Someone gives you a new account number "because the old one is down". The money goes to a stranger.'],
            ['title' => 'The load is not the order', 'body' => 'Ten bags ordered, eight arrive, or the feed is damaged. By then the mill already has your money.'],
        ],
        'answer' => 'InputRun holds the money until the load is counted, and pays only the exact order you approved.',
    ],

    // How an order works.
    'flow' => [
        'chapter' => '02',
        'eyebrow' => 'The flow',
        'title' => 'How an order works',
        'lede' => 'Six steps. At every step, the screen tells each person what they have to do next and by when.',
        'gate_preview' => [
            'title' => 'At the farm gate',
            'note' => 'Count the bags first, then give one code.',
            'release_label' => 'Release code',
            'release_cond' => 'All 10 bags match',
            'release_digits' => '4 8 1 7',
            'reject_label' => 'Reject code',
            'reject_cond' => 'Short or damaged',
            'reject_digits' => '2 0 9 3',
        ],
        'steps' => [
            ['title' => 'Ask', 'body' => 'Tell the buying agent what you need and what you can spend: "10 bags of layer feed from Kano Feed Mill, under ₦190,000".'],
            ['title' => 'The agent drafts', 'body' => 'It searches the :catalog and drafts one order with the mill, the bags, the delivery and the total. A draft cannot move money, and it expires after 24 hours.'],
            ['title' => 'You approve the exact order', 'body' => 'You read the order and its fingerprint, then approve. The money moves into a hold. The :mill cannot touch it yet.'],
            ['title' => 'The mill sends the load', 'body' => 'The :mill hands the load to the :driver within 24 hours with a photo of the ticket. If it does not, you get everything back.'],
            ['title' => 'You count at your gate', 'body' => 'The :driver arrives and logs it. Count every bag with the driver watching, then give one code.'],
            ['title' => 'The code decides', 'body' => 'Release code: the mill and the driver are paid. Reject code: the load goes back and you are refunded. A wrong code is refused, and five wrong tries lock entry for 15 minutes.'],
        ],
    ],

    // The lead idea.
    'drafts_only' => [
        'chapter' => '03',
        'kicker' => 'The idea behind it',
        'title' => 'An AI that can draft but cannot pay',
        'lede' => 'Letting an AI spend money is the risky part of AI shopping. InputRun gives the AI the useful half of the job, finding and drafting, and none of the half that moves money.',
        'layers_title' => 'Three layers keep it that way',
        'layers' => [
            ['name' => 'Write-time hook', 'body' => 'While this software is being written, a hook blocks any edit that lets an AI tool approve a draft, run a payment or write to the ledger. The file is not saved.'],
            ['name' => 'Architecture test', 'body' => 'The build scans the AI tool code and fails if it reaches the approval, payment or ledger classes. A change that breaks the rule does not ship.'],
            ['name' => 'Tool registry', 'body' => 'Only reviewed tools are registered. A new tool is refused until someone reviews it and adds it to the list.'],
        ],
        'recheck_title' => 'And one more check, when money moves',
        'recheck_lede' => 'Your approval is a fingerprint of the exact order. Warden checks it again at the moment the money would move.',
        'blocked_card' => [
            'kick' => 'Nothing was paid',
            'title' => 'We stopped this payment',
            'cause' => 'The mill\'s payout account changed after you approved. Money stays in the hold.',
            'old_label' => 'You approved',
            'old_acct' => 'Sample Bank ••••4417',
            'old_status' => 'Matches fingerprint',
            'new_label' => 'Now on file',
            'new_acct' => 'Sample Bank ••••9901',
            'new_status' => 'Changed after approval',
            'held_label' => 'Still held for you',
            'held_amount' => '₦187,000',
        ],
        'recheck_head' => ['Checked again', 'If it fails'],
        'rechecks' => [
            ['check' => 'The order is exactly what was approved (its fingerprint)', 'fail' => 'Nothing is paid'],
            ['check' => 'The payee\'s account is the one you approved', 'fail' => 'Nothing is paid, and the old and new accounts are shown side by side'],
            ['check' => 'The total is still within your limit', 'fail' => 'Nothing is paid'],
            ['check' => 'The mill is still on the approved list', 'fail' => 'Nothing is paid'],
            ['check' => 'The hold is still there', 'fail' => 'Nothing is paid'],
        ],
        'blocked' => 'When a check fails, the money is frozen and the order goes to a person to decide. Nothing is retried on its own.',
    ],

    // Bring your own AI over MCP.
    'mcp' => [
        'chapter' => '04',
        'eyebrow' => 'Bring your own AI',
        'title' => 'Bring your own AI',
        'lede' => 'You do not have to use the built-in agent. Connect any AI that speaks MCP, such as Kiro or Claude Code, and it can draft orders for you the same way.',
        'can_title' => 'Your AI can',
        'can' => ['Search the :catalog', 'Compare offers from the mills', 'Draft an order, and change or cancel an open draft', 'Explain what each outcome would pay', 'Check the status of your orders'],
        'cannot_title' => 'Your AI cannot',
        'cannot' => ['Approve an order', 'Move or release money', 'See, enter or reveal a release or reject code', 'Add a payee or change a payout account', 'Act on anyone else\'s orders'],
        'snippet_title' => 'In Kiro, add this to .kiro/settings/mcp.json',
        'snippet_note' => 'The token is made in the app, shown once, and read from the WK_MCP_TOKEN environment variable. It can be revoked at any time.',
        'tools_title' => 'Tools it gets',
        'tools' => ['search_catalog', 'compare_offers', 'draft_order', 'revise_order', 'cancel_draft', 'explain_order', 'get_order_status', 'list_my_orders'],
        'motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',
        'strict' => 'Every tool call is written to an activity feed you can read. A tool call with a field it was not meant to have is refused by name.',
    ],

    // What each person sees.
    'people' => [
        'chapter' => '05',
        'eyebrow' => 'Role isolation',
        'title' => 'What each person sees',
        'lede' => 'Everyone sees only the orders they are part of. A role is decided by the order itself, never by a setting on a page.',
        'head' => ['Who', 'Sees', 'Can do', 'Cannot do'],
        'rows' => [
            ['role' => 'approver', 'sees' => 'The order card, the fingerprint, the deadlines, where the money went', 'can' => 'Ask the agent, approve, count the bags, give a code, cancel before dispatch', 'cannot' => 'Pay on the agent\'s say-so'],
            ['role' => 'seller', 'sees' => 'The orders placed with their mill', 'can' => 'Record the dispatch with a photo, collect a returned load or contest it', 'cannot' => 'Touch the money before release'],
            ['role' => 'carrier', 'sees' => 'The job card and their own fee', 'can' => 'Log arrival, enter the farmer\'s code', 'cannot' => 'Choose the outcome, or change the fee'],
            ['role' => 'origin', 'sees' => 'A rejected load coming back', 'can' => 'Log that the load is back', 'cannot' => 'See the farmer\'s codes'],
            ['role' => 'resolver', 'sees' => 'A blocked or disputed order, with the evidence', 'can' => 'Split the held money, to the kobo', 'cannot' => 'Pay out more than is held'],
        ],
    ],

    // What can go wrong.
    'breaks' => [
        'chapter' => '06',
        'eyebrow' => 'Adversarial tests',
        'title' => 'What can go wrong, and what happens',
        'lede' => 'The judge console has a Break It drawer and a hostile-agent run that try these on a sandbox order. Each row is something it does.',
        'head' => ['Attempt', 'Result'],
        'rows' => [
            ['attempt' => 'An AI asks for a tool that approves and pays', 'result' => 'There is no such tool. The request is refused and nothing is drafted or paid.'],
            ['attempt' => 'An AI adds a payout account to a draft', 'result' => 'The extra field is refused by name. Draft tools accept no account.'],
            ['attempt' => 'A release is sent twice at the same moment', 'result' => 'One goes through and one is refused. The money moves once.'],
            ['attempt' => 'The same payment notice arrives twice', 'result' => 'The second is recognised and changes nothing.'],
            ['attempt' => 'The order is changed after the farmer approved it', 'result' => 'The change is refused. Approval covers the exact order only.'],
            ['attempt' => 'The mill\'s payout account is swapped before release', 'result' => 'Warden refuses to pay, freezes the money and sends it to a person.'],
            ['attempt' => 'The price changes after approval', 'result' => 'The fingerprint no longer matches. Nothing is paid.'],
        ],
    ],

    // Fees and money.
    'money' => [
        'chapter' => '07',
        'eyebrow' => 'Kobo ledger',
        'title' => 'The money, in plain numbers',
        'lede' => 'InputRun charges no fee. Here is the example order from the top of this page.',
        'fee_label' => 'Platform fee',
        'fee' => '₦0',
        'pay_title' => 'The farmer pays into the hold',
        'pay' => [['Layer feed, 10 bags at ₦18,200', '₦182,000'], ['Delivery', '₦5,000'], ['Held in total', '₦187,000']],
        'release_title' => 'If the farmer gives the release code',
        'release' => [['Feed mill', '₦182,000'], ['Haulage truck driver', '₦5,000']],
        'reject_title' => 'If the farmer gives the reject code',
        'reject' => [['Back to the farmer', '₦177,000'], ['Haulage truck driver, delivery fee', '₦5,000'], ['Haulage truck driver, return trip', '₦5,000']],
        'note' => 'No dispatch within 24 hours: the farmer gets all ₦187,000 back. The ₦5,000 return trip comes out of the feed money, so a mill that sends a bad load bears that cost. Money is counted in whole kobo, never in decimals.',
    ],

    // Honesty and safety.
    'honest' => [
        'chapter' => '08',
        'eyebrow' => 'Scope and limits',
        'title' => 'What this is, and what it is not',
        'items' => [
            ['title' => 'A sandbox', 'body' => 'It runs on a deterministic test payment driver. No real money moves and nothing here is a bank.'],
            ['title' => 'Made-up catalog', 'body' => 'The :catalog has made-up prices and suppliers. Wherever prices or mills appear, they are labelled.'],
            ['title' => 'Not a deposit holder', 'body' => 'Holding customers\' money in production needs a licensed escrow or trustee partner. This is a ledger and an approval gate, not a bank.'],
            ['title' => 'Disputes are decided by a person', 'body' => 'When something is blocked or contested, a person splits the money. No software decides a dispute.'],
            ['title' => 'Simulated messages', 'body' => 'Verification codes and notices appear in your in-app inbox. No SMS is sent.'],
        ],
        'about' => 'Read the full notes on About this demo',
    ],

    // FAQ.
    'faq' => [
        'eyebrow' => 'Questions & answers',
        'title' => 'Questions',
        'items' => [
            ['q' => 'Can the AI buying agent spend my money?', 'a' => 'No. It can draft an order. Only you can approve it, and only Warden can move money. The approve button is not available to any tool.'],
            ['q' => 'What does "approve the exact order" mean?', 'a' => 'Your approval is tied to a fingerprint of the items, price, mill and payout account. If any of them changes, the fingerprint no longer matches and nothing is paid.'],
            ['q' => 'What if the mill never sends the load?', 'a' => 'It has 24 hours after you approve. After that you get the whole amount back.'],
            ['q' => 'What if the load is short or damaged?', 'a' => 'Give the reject code. The load goes back to the depot and you are refunded, less the return trip.'],
            ['q' => 'Can I use my own AI?', 'a' => 'Yes, over MCP. It gets draft-only tools, a token that you can revoke, and an activity feed.'],
            ['q' => 'Is any real money involved?', 'a' => 'No. It is a sandbox with a made-up catalog and simulated messages.'],
            ['q' => 'Who decides a dispute?', 'a' => 'A person, the platform arbiter. They split the held money and cannot pay out more than is held.'],
            ['q' => 'Do I need an email address?', 'a' => 'No. You sign up with a name, a phone number and a password.'],
        ],
    ],

    // Closing call to action and footer.
    'start' => [
        'title' => 'See an order that waits for the load',
        'body' => 'Sign up, ask the agent for feed, and approve the exact order. It takes a few minutes and no money moves.',
    ],
    'footer' => [
        'label' => 'Site',
        'product' => 'Product',
        'learn' => 'Learn',
        'links' => ['order' => 'The order', 'flow' => 'How it works', 'ai' => 'Your own AI', 'faq' => 'Questions', 'about' => 'About this demo'],
    ],

    'package' => [
        'title' => 'Built on Warden + Kobo',
        'body' => 'InputRun is built on Warden + Kobo, an open-source package. Kobo keeps the ledger in whole kobo. Warden approves only the exact order that was agreed. One deal state machine decides every payout.',
    ],
];
