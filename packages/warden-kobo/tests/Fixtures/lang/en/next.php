<?php

declare(strict_types=1);

// Neutral fixture for the next-step tests: keys are next.{state}.{role}; role labels come from the app, not here.
return [
    'nothing' => 'Nothing is needed from you right now.',
    'funded' => ['seller' => 'Send the parcel before :when', 'buyer' => 'Waiting for dispatch; you can cancel before :when'],
    'dispatched' => ['carrier' => 'Deliver and log arrival before :when', 'seller' => 'Parcel is on the way', 'buyer' => 'Parcel is on the way'],
    'arrived' => ['buyer' => 'Check the parcel, then give a code before :when', 'carrier' => 'Ask the buyer for a code'],
    'rejected_in_return_transit' => ['carrier' => 'Take the parcel back before :when', 'seller' => 'Parcel is coming back'],
    'return_at_origin' => ['seller' => 'Collect or contest before :when', 'origin' => 'Hold the parcel for collection'],
    'disputed_pending_resolution' => ['resolver' => 'Decide how the held money is split'],
];
