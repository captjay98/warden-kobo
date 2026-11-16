<?php

declare(strict_types=1);

// WaybillSafe's words for the account screens (R21, R23, R26). Neutral keys; labels of roles come from config/roles.php.
return [
    'link' => [
        'title' => 'This link cannot be used',
        'help' => 'Ask the vendor for a new link. Nothing was paid.',
    ],
    'nav' => ['label' => 'Account', 'my_deals' => 'My deals', 'inbox' => 'Inbox', 'account' => 'Account', 'drivers' => 'My drivers'],
    'deals' => [
        'title' => 'My deals',
        'open' => 'Open',
        'finished' => 'Finished',
        'empty' => 'No deals here yet.',
        'create' => 'Create a deal',
        'invite_not_yours' => 'This invite is not for you.',
        'state' => [
            'drafted' => 'Waiting for the buyer', 'funded' => 'Paid into hold', 'dispatched' => 'On the way', 'arrived' => 'Parcel arrived',
            'rejected_in_return_transit' => 'Coming back', 'return_at_origin' => 'Back at the origin park', 'disputed_pending_resolution' => 'Blocked: a person is checking',
            'completed_released' => 'Released', 'completed_auto_released' => 'Released automatically', 'completed_returned_refunded' => 'Refunded',
            'completed_not_returned' => 'Paid to the vendor', 'cancelled' => 'Cancelled', 'cancelled_refunded' => 'Cancelled and refunded',
            'expired_refunded' => 'Refunded: not sent in time', 'resolved' => 'Resolved by a person',
        ],
    ],
    'inbox' => ['title' => 'Inbox', 'empty' => 'No messages yet.'],
    'drivers' => [
        'title' => 'My drivers',
        'intro' => 'Drivers you work with. They must accept your invite in their own inbox before you can name them on a deal.',
        'phone' => 'Driver phone number',
        'send' => 'Send invite',
        'accepted' => 'Accepted',
        'invited' => 'Invited',
        'cancel' => 'Cancel invite',
        'none' => 'No drivers yet.',
        'left' => ':hours h left',
    ],
];
