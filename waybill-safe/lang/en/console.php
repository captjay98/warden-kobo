<?php

declare(strict_types=1);

// The judge console's "Start here" panel (first run). The package renders it; the words are this app's.
return [
    'start' => [
        'title' => 'Start here',
        'new_deal' => 'New deal',
        'steps' => [
            'Play each role from the tabs: Online vendor, Buyer, Motor Park Driver, Origin Motor Park and the Platform Dispute Resolver.',
            'Move the deal along: the Vendor hands the parcel to the Driver and records dispatch, the Driver marks arrival, then the Buyer\'s code decides the money.',
            'Then try the Time Machine and Break It in the bar below to see Warden and Kobo hold when things go wrong.',
        ],
    ],
    // A draft with no deal behind it: cancelled, or expired before it was approved.
    'closed' => [
        'cancelled' => 'This deal was cancelled.',
        'expired' => 'This draft expired.',
    ],
    // The Break It heist (Heist spec): what the vault holds, in this app's words.
    'heist' => [
        'vault' => 'The vault holds a :price parcel and a :fee.',
        'fee_label' => 'Driver fee',
    ],
];
