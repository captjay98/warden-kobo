<?php

declare(strict_types=1);

// WaybillSafe's words for the account screens (R21, R23, R26). Neutral keys; labels of roles come from config/roles.php.
return [
    // One short line under each account heading: what the account is for.
    'lead' => [
        'sign_up' => 'Pay, ship or collect on waybill deals you are part of. No email.',
        'sign_in' => 'Sign in to see the deals you are part of.',
        'profile' => 'Where your share of a deal is paid.',
    ],
    'link' => [
        'title' => 'This link cannot be used',
        'help' => 'Ask the vendor for a new link. Nothing was paid.',
    ],
    'nav' => ['label' => 'Account', 'my_deals' => 'My deals', 'inbox' => 'Inbox', 'account' => 'Account', 'drivers' => 'My drivers', 'menu' => 'Menu', 'menu_close' => 'Close menu'],
    'deals' => [
        'title' => 'My deals',
        'open' => 'Open',
        'finished' => 'Finished',
        'empty' => 'No deals here yet.',
        'drafts' => 'Drafts waiting for you',
        'drafts_help' => 'Nothing is paid until you approve one. A draft that is not approved in time is dropped.',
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
    // The product panel beside the account forms on a wide screen (sample content, not a real deal).
    'aside' => [
        'kicker' => 'Example waybill',
        'signup_title' => 'Your deals, on one waybill',
        'signup_body' => 'Once you have an account, every deal you are part of shows as a waybill like this one: the exact terms, what is held and what happens next.',
        'signin_title' => 'Pick up where the parcel is',
        'signin_body' => 'Your deals, your inbox and your drivers are one sign-in away. Messages in this sandbox are simulated and no real text is sent.',
        'profile_title' => 'Where your money lands',
        'profile_body' => 'An online vendor and a motor park driver need a payout account on file before they can be named on a deal. A buyer is paid back to the account that paid.',
        'judge_title' => 'A sandbox with its own deal',
        'judge_body' => 'Judges get a private workspace with a sample deal already in it, the judge console, the Time Machine and Break It. No real money moves.',
        'codes_title' => 'Two codes decide the deal',
        'codes_body' => 'When the parcel arrives the buyer opens the carton, then gives the driver one of two codes. These are example codes.',
    ],
    'cols' => ['deal' => 'Deal', 'role' => 'Your role', 'state' => 'State', 'amount' => 'Amount', 'next' => 'What happens next', 'driver' => 'Driver', 'phone' => 'Phone', 'status' => 'Status'],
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
