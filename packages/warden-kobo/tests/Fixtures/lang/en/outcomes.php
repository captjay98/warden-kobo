<?php

declare(strict_types=1);

// Neutral fixture language file for the 18.5 consistency test: role keys only, no app words (R3.1).
return [
    'release' => ['seller' => 'You receive :amount', 'carrier' => 'You are paid :amount for the trip', 'buyer_none' => 'You pay nothing more; the parcel is yours'],
    'pickup_expired' => ['seller' => 'You receive :amount', 'carrier' => 'You are paid :amount for the trip'],
    'cancel' => ['buyer' => 'You get :amount back'],
    'dispatch_expired' => ['buyer' => 'You get :amount back'],
    'reject_parcel' => ['carrier' => 'You are paid :amount for the trip'],
    'dispute' => ['carrier' => 'You are paid :amount for the trip'],
    'return_expired' => ['seller' => 'You receive :amount'],
    'seller_confirm' => ['carrier' => 'You are paid :amount for the return', 'buyer' => 'You get :amount back'],
    'collection_expired' => ['carrier' => 'You are paid :amount for the return', 'buyer' => 'You get :amount back'],
    'reject_returned' => ['carrier' => 'You are paid :amount for both trips', 'buyer' => 'You get :amount back when it arrives there', 'seller_none' => 'You receive nothing; the parcel is on its way back to you'],
    'reject_not_returned' => ['carrier' => 'You are paid :amount for the trip', 'seller' => 'You receive :amount'],
    'not_returned' => ['carrier' => 'You are paid :amount for the trip', 'seller' => 'You receive :amount', 'buyer_none' => 'You get nothing back; the item was not returned'],

    // "Nothing" sentences (design 19.7): {role}_none, for a viewer with no leg in an outcome.
    'nothing' => 'Nothing is paid to you in this outcome',

    'breakdown' => [
        'total' => 'Buyer pays :amount',
        'platform' => 'Platform fee − :amount',
        'you_get' => 'You receive :amount',
    ],
];
