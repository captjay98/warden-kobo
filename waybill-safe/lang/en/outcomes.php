<?php

declare(strict_types=1);

// WaybillSafe plain-words outcomes (design 18.5). Keys: outcomes.{event}.{neutral role}. :amount is always forRole().
// The consistency test (PlainWordsConsistency) checks every amount here against the planner's legs.
return [
    'release' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the trip',
        'buyer_none' => 'You pay nothing more; the parcel is yours',
    ],
    'pickup_expired' => [
        'seller' => 'You receive :amount',
        'carrier' => 'You are paid :amount for the trip',
        'buyer_none' => 'The parcel stays at the destination park at your risk',
    ],
    'cancel' => ['buyer' => 'You get :amount back'],
    'dispatch_expired' => ['buyer' => 'You get :amount back because the parcel was not sent in time'],
    'reject_parcel' => ['carrier' => 'You are paid :amount for the trip'],
    'dispute' => ['carrier' => 'You are paid :amount for the trip'],
    'return_expired' => ['seller' => 'You receive :amount'],
    'seller_confirm' => ['carrier' => 'You are paid :amount for the return trip', 'buyer' => 'You get :amount back'],
    'collection_expired' => ['carrier' => 'You are paid :amount for the return trip', 'buyer' => 'You get :amount back'],
    'reject_returned' => [
        'carrier' => 'You are paid :amount for both trips',
        'buyer' => 'You get :amount back when it arrives there',
        'seller_none' => 'You receive nothing; the parcel is on its way back to you',
    ],
    'reject_not_returned' => ['carrier' => 'You are paid :amount for the trip', 'seller' => 'You receive :amount'],
    'not_returned' => [
        'carrier' => 'You are paid :amount for the trip',
        'seller' => 'You receive :amount',
        'buyer_none' => 'You get nothing back; the parcel was not returned in time',
    ],

    // The deal's own windows (deal-deadlines). :duration comes from WindowWords; role words come from config/roles.php.
    'windows' => [
        'summary' => 'Hand it to a :driver within :dispatch. It arrives within :transit.',
        'dispatch' => 'The :vendor hands it to a :driver within :duration, or you get all :amount back.',
        'dispatch_vendor' => 'Hand the parcel to the :driver within :duration, or the :buyer gets everything back.',
        'transit' => 'It reaches :park within :duration of the handover.',
        'pickup' => 'After the arrival message you have :duration to check it and give a code.',
        'pickup_vendor' => 'You are paid when the :buyer gives the release code, or :duration after arrival if they do nothing.',
        'collection' => 'The vendor has :duration to collect it.',
        'change' => 'Change the times',
        'dispatch_label' => 'Hand it to a driver within',
        'transit_label' => 'It arrives within',
        'heading' => 'The times you agree to',
    ],
    'duration' => [
        'hours' => '{1} :count hour|[2,*] :count hours',
        'days' => '{1} :count day|[2,*] :count days',
    ],

    'blocked' => ['payout_account' => 'The payout account on this deal changed after it was approved, so the payout was stopped and nothing was paid out. Your money stays held and a person will decide.'],

    // A party with a view of the deal and nothing to do on it (destination park staff).
    'viewer' => ['nothing' => 'Nothing for you to do on this deal. The :driver logs the arrival, and the buyer is told.'],

    // The parcel screen when no code can act (a dispute is open, or the deal is finished).
    'closed' => [
        'title' => 'No code is needed now',
        'disputed' => 'The clocks are stopped and the money stays held. The :resolver decides.',
        'other' => 'This deal is no longer waiting at the park, so no code can act on it. Track it to see where it stands.',
    ],

    'origin' => ['mcp' => 'Drafted by your connected AI (:client)'],

    'nothing' => 'Nothing is paid to you in this outcome',

    'breakdown' => [
        'total' => 'Buyer pays :amount',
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
