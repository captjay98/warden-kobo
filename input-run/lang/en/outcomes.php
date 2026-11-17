<?php

declare(strict_types=1);

// InputRun plain-words outcomes (design 18.5). Keys: outcomes.{event}.{neutral role}. :amount is always forRole().
// The consistency test (PlainWordsConsistency) checks every amount here against the planner's legs.
return [
    'release' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the trip',
        'buyer_none' => 'You pay nothing more; the feed is yours',
    ],
    'pickup_expired' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the trip',
        'buyer_none' => 'The load stays at the farm gate at your risk',
    ],
    'cancel' => ['buyer' => 'You get :amount back'],
    'dispatch_expired' => ['buyer' => 'You get :amount back because the load was not sent in time'],
    'reject_parcel' => ['carrier' => 'You are paid :amount for the trip'],
    'dispute' => ['carrier' => 'You are paid :amount for the trip'],
    'return_expired' => ['seller' => 'You receive :amount'],
    'seller_confirm' => ['carrier' => 'You are paid :amount for the return trip', 'buyer' => 'You get :amount back'],
    'collection_expired' => ['carrier' => 'You are paid :amount for the return trip', 'buyer' => 'You get :amount back'],
    'reject_returned' => [
        'carrier' => 'You are paid :amount for both trips',
        'buyer' => 'You get :amount back when it arrives there',
        'seller_none' => 'You receive nothing; the load is on its way back to the mill',
    ],
    'reject_not_returned' => ['carrier' => 'You are paid :amount for the trip', 'seller' => 'You receive :amount'],
    'not_returned' => [
        'carrier' => 'You are paid :amount for the trip',
        'seller' => 'You receive :amount',
        'buyer_none' => 'You get nothing back; the load was not returned in time',
    ],

    'origin' => ['mcp' => 'Drafted by your connected AI (:client)'],

    'nothing' => 'Nothing is paid to you in this outcome',

    'breakdown' => [
        'total' => 'Farmer pays :amount',
        'platform' => 'Platform fee − :amount',
        'you_get' => 'You receive :amount',
    ],
    // "Where the money went" (B5, F3): each paid-out row, named by its payee (WardenKobo\Queries\PayoutRows). Display only.
    'went' => [
        'refund' => 'You (refund)',
        'platform' => 'Platform fee',
        'other' => 'Other account',
        'leg' => ['outbound' => ':role, outbound', 'return' => ':role, return trip'],
    ],
];
