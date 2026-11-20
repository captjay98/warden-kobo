<?php

declare(strict_types=1);

// About this demo (the full details moved off the landing page, 20 Nov 2026). Words only.
// :farmer, :mill, :driver and :agent are role labels from config/roles.php (RoleLabel::inSentence); :catalog is the sample catalog label.
return [
    'title' => 'About this demo',
    'sandbox' => 'This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.',
    'toc_label' => 'On this page',
    'toc' => ['flow' => 'How an order works', 'rule' => 'The draft-only rule', 'own-ai' => 'Your own AI', 'people' => 'Who sees what', 'breaks' => 'What can go wrong', 'money' => 'The money', 'honest' => 'Limits', 'faq' => 'Questions'],
    'rule_motto' => 'Your AI can draft. Only you can approve. Only Warden can pay.',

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
];
