<?php

declare(strict_types=1);

// MaiGida plain-words outcomes. Keys: outcomes.{event}.{neutral role}. :amount is always NairaFormatter::forRole().
// Neutral roles here: seller = the landlord, carrier = the letting agent, buyer = the tenant.
return [
    'release' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the letting',
        'buyer_none' => 'You pay nothing more; the keys are yours',
    ],
    'pickup_expired' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the letting',
        'buyer_none' => 'The handover window closed, so the rent is paid out and the keys are yours',
    ],
    'cancel' => ['buyer' => 'You get :amount back'],
    'dispatch_expired' => ['buyer' => 'You get :amount back because the flat was not ready in time'],
    // Row 18: the tenant rejects at the keys. Everything goes back to the tenant; the agent is paid nothing.
    'reject_no_return' => [
        'buyer' => 'You get :amount back, all of it',
        'carrier_none' => 'You are paid nothing; the tenant rejected the flat at the keys',
        'seller_none' => 'You receive nothing; the tenant rejected the flat at the keys',
    ],
    'reject_parcel' => ['carrier' => 'You are paid :amount for the letting'],
    'dispute' => ['carrier' => 'You are paid :amount for the letting'],
    'return_expired' => ['seller' => 'You receive :amount'],
    'seller_confirm' => ['carrier' => 'You are paid :amount', 'buyer' => 'You get :amount back'],
    'collection_expired' => ['carrier' => 'You are paid :amount', 'buyer' => 'You get :amount back'],
    'reject_returned' => [
        'carrier' => 'You are paid :amount',
        'buyer' => 'You get :amount back',
        'seller_none' => 'You receive nothing',
    ],
    'reject_not_returned' => ['carrier' => 'You are paid :amount', 'seller' => 'You receive :amount'],
    'not_returned' => [
        'carrier' => 'You are paid :amount',
        'seller' => 'You receive :amount',
        'buyer_none' => 'You get nothing back',
    ],

    'windows' => [
        'heading' => 'The times you agree to',
    ],
    'duration' => [
        'hours' => '{1} :count hour|[2,*] :count hours',
        'days' => '{1} :count day|[2,*] :count days',
    ],

    'blocked' => ['payout_account' => 'The payout account on this letting changed after it was approved, so the payout was stopped and nothing was paid out. The rent stays held and a person will decide.'],
    'origin' => ['mcp' => 'Drafted by your connected AI (:client)'],
    'nothing' => 'Nothing is paid to you in this outcome',
];
