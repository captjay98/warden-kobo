<?php

declare(strict_types=1);

// InputRun's words for the account screens (R21, R23, R26). Neutral keys; labels of roles come from config/roles.php.
return [
    // One short line under each account heading: what the account is for.
    'lead' => [
        'sign_up' => 'Order farm inputs and approve the exact order. No email.',
        'sign_in' => 'Sign in to see the orders you are part of.',
        'profile' => 'Where your share of an order is paid.',
    ],
    'panel' => [
        'label' => 'What you approve',
        'kicker' => 'What you approve',
        'title' => 'The exact order, nothing else',
        'body' => 'Your AI buying agent drafts the order. You read it and approve it here. Warden pays only what you approved.',
        'note' => 'An example card. The Sample Feed Mill Catalog has made-up prices and suppliers, and no real money moves.',
    ],
    'link' => [
        'title' => 'This link cannot be used',
        'help' => 'Ask the buying agent for a new order link. Nothing was paid.',
    ],
    'nav' => ['label' => 'Account', 'my_orders' => 'My orders', 'inbox' => 'Inbox', 'account' => 'Account', 'drivers' => 'My drivers', 'buy' => 'Buy feed', 'menu' => 'Menu', 'menu_close' => 'Close menu'],
    'orders' => [
        'title' => 'My orders',
        'open' => 'Open',
        'finished' => 'Finished',
        'empty' => 'No orders here yet.',
        'drafts' => 'Drafts waiting for you',
        'drafts_help' => 'Nothing is paid until you approve one. A draft that is not approved in time is dropped.',
        'create' => 'Buy feed',
        'invite_not_yours' => 'This invite is not for you.',
        'state' => [
            'drafted' => 'Waiting for your approval', 'funded' => 'Paid into hold', 'dispatched' => 'On the way', 'arrived' => 'Load at the farm gate',
            'rejected_in_return_transit' => 'Coming back to the depot', 'return_at_origin' => 'Back at the depot', 'disputed_pending_resolution' => 'Blocked: a person is checking',
            'completed_released' => 'Released', 'completed_auto_released' => 'Released automatically', 'completed_returned_refunded' => 'Refunded',
            'completed_not_returned' => 'Paid to the feed mill', 'cancelled' => 'Cancelled', 'cancelled_refunded' => 'Cancelled and refunded',
            'expired_refunded' => 'Refunded: not sent in time', 'resolved' => 'Resolved by a person',
        ],
    ],
    'inbox' => ['title' => 'Inbox', 'empty' => 'No messages yet.'],
    'drivers' => [
        'title' => 'My drivers',
        'intro' => 'Haulage drivers you work with. They must accept your invite in their own inbox before an order can name them. The first one who accepts is your default.',
        'phone' => 'Driver phone number',
        'send' => 'Send invite',
        'accepted' => 'Accepted',
        'invited' => 'Invited',
        'cancel' => 'Cancel invite',
        'none' => 'No drivers yet. Without one, farmers cannot order from your mill.',
        'left' => ':hours h left',
    ],
];
