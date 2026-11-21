<?php

declare(strict_types=1);

// The judge console's "Start here" panel (first run). The package renders it; the words are this app's.
return [
    'start' => [
        'title' => 'Start here',
        'new_deal' => 'New order',
        'steps' => [
            'Play each role from the tabs: AI Buying Agent, Farmer, Feed Mill, Feed Mill Depot, Haulage Truck Driver and the Platform Arbiter.',
            'Move the order along: the Farmer approves the exact order, the Mill dispatches, the Driver marks arrival, then the Farmer\'s code decides the money.',
            'Then try the Time Machine and Break It in the bar below to see Warden and Kobo hold when things go wrong.',
        ],
    ],
    // A draft with no deal behind it: cancelled, or expired before it was approved.
    'closed' => [
        'cancelled' => 'This order was cancelled.',
        'expired' => 'This draft expired.',
    ],
    // The Break It heist (Heist spec): what the vault holds, in this app's words.
    'heist' => [
        'vault' => 'The vault holds :qty bags of layer feed from the Sample Feed Mill Catalog.',
        'fee_label' => 'Haulage fee',
    ],
];
