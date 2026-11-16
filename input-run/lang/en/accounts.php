<?php

declare(strict_types=1);

// InputRun's words for the account screens (R21, R23, R26). Neutral keys; labels of roles come from config/roles.php.
return [
    'link' => [
        'title' => 'This link cannot be used',
        'help' => 'Ask the buying agent for a new order link. Nothing was paid.',
    ],
    'nav' => ['label' => 'Account', 'my_orders' => 'My orders', 'inbox' => 'Inbox', 'account' => 'Account', 'drivers' => 'My drivers', 'buy' => 'Buy feed'],
    'orders' => [
        'title' => 'My orders',
        'open' => 'Open',
        'finished' => 'Finished',
        'empty' => 'No orders here yet.',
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
