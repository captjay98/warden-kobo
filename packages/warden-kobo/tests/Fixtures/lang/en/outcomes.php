<?php

declare(strict_types=1);

// Neutral fixture language file for the 18.5 consistency test: role keys only, no app words (R3.1).
return [
    'release' => ['seller' => 'You receive :amount', 'carrier' => 'You are paid :amount for the trip'],
    'pickup_expired' => ['seller' => 'You receive :amount', 'carrier' => 'You are paid :amount for the trip'],
    'cancel' => ['buyer' => 'You get :amount back'],
    'dispatch_expired' => ['buyer' => 'You get :amount back'],
    'reject_parcel' => ['carrier' => 'You are paid :amount for the trip'],
    'dispute' => ['carrier' => 'You are paid :amount for the trip'],
    'return_expired' => ['seller' => 'You receive :amount'],
    'seller_confirm' => ['carrier' => 'You are paid :amount for the return', 'buyer' => 'You get :amount back'],
    'collection_expired' => ['carrier' => 'You are paid :amount for the return', 'buyer' => 'You get :amount back'],
    'reject_returned' => ['carrier' => 'You are paid :amount for both trips', 'buyer' => 'You get :amount back when it arrives there'],
    'reject_not_returned' => ['carrier' => 'You are paid :amount for the trip', 'seller' => 'You receive :amount'],

    'breakdown' => [
        'total' => 'Buyer pays :amount',
        'platform' => 'Platform fee − :amount',
        'you_get' => 'You receive :amount',
    ],
];
