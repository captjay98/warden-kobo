<?php

declare(strict_types=1);

// WaybillSafe next steps (design 18.7). Keys: next.{state}.{neutral role}; :when is the deadline.
return [
    'nothing' => 'Nothing is needed from you right now.',
    'drafted' => [
        'approver' => 'Check the exact terms and pay into the hold before :when, or the link expires',
    ],
    'funded' => [
        'seller' => 'Send the parcel at the origin park before :when',
        'buyer' => 'The money is held. The vendor must send the parcel before :when, or you get it all back',
    ],
    'dispatched' => [
        'carrier' => 'Deliver the parcel and log arrival before :when',
        'seller' => 'The parcel is on the way. The driver has until :when',
        'buyer' => 'The parcel is on the way. It should arrive before :when',
    ],
    'arrived' => [
        'buyer' => 'Give the driver one code before :when',
        'buyer_open' => 'Give the driver one code when you have checked it',
        'carrier' => 'Ask the buyer for a code after they check the parcel',
    ],
    'rejected_in_return_transit' => [
        'carrier' => 'Take the parcel back to the origin park before :when',
        'seller' => 'The buyer rejected the parcel. It is coming back to the origin park',
    ],
    'return_at_origin' => [
        'seller' => 'Collect the parcel at the origin park, or contest it, before :when',
        'origin' => 'Hold the parcel until the vendor collects it',
    ],
    'disputed_pending_resolution' => [
        'resolver' => 'Decide how the held money is split. The clocks are stopped',
    ],
];
