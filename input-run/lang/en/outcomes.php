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
    // The order's own windows (deal-deadlines). :duration comes from WindowWords; role words come from config/roles.php.
    'windows' => [
        'heading' => 'The times you agree to',
        'dispatch' => 'The :mill hands it to the :driver within :duration, or you get all :amount back.',
        'transit' => 'It reaches :place within :duration of the handover.',
        'pickup' => 'After the arrival message you have :duration to count the bags and give a code.',
        'collection' => 'The feed mill has :duration to collect it.',
    ],
    'duration' => [
        'hours' => '{1} :count hour|[2,*] :count hours',
        'days' => '{1} :count day|[2,*] :count days',
    ],
    'approve' => [
        'details' => 'Details',
        'gate_line' => 'At your gate, count the bags with the driver watching. Right count: give the release code. Wrong or short: give the reject code.',
        'return_fee_deal' => 'To keep ordering frictionless (no upfront deposit from the feed mill), the :fee return haulage fee on a rejected load is taken from the :item feed hold (:refund refunded to the farmer, :fee to the driver on return to the depot). In production with vetted mills, mills would lock a :fee return bond so the farmer gets the full :item back.',
        'return_back' => ':refund back if rejected',
        'return_pays' => ':fee pays the driver\'s return trip',
    ],

    // The gate screen when no code can act (a dispute is open, or the order is finished).
    'closed' => [
        'title' => 'No code is needed now',
        'disputed' => 'The clocks are stopped and the money stays held. The :resolver decides.',
        'other' => 'This order is no longer waiting at the gate, so no code can act on it. Track it to see where it stands.',
    ],

    'chat' => ['earlier' => 'Show earlier messages (:count)'],

    'went' => [
        'refund' => 'You (refund)',
        'platform' => 'Platform fee',
        'other' => 'Other account',
        'leg' => ['outbound' => ':role, outbound', 'return' => ':role, return trip'],
    ],
];
