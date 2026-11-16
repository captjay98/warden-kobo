<?php

declare(strict_types=1);

// InputRun next steps (design 18.7). Keys: next.{state}.{neutral role}; :when is the deadline.
return [
    'nothing' => 'Nothing is needed from you right now.',
    'drafted' => [
        'approver' => 'Check the exact order and approve it before :when, or the draft expires',
    ],
    'funded' => [
        'seller' => 'Send the load at the depot before :when',
        'buyer' => 'The money is held. The feed mill must send the load before :when, or you get it all back',
    ],
    'dispatched' => [
        'carrier' => 'Deliver the load and log arrival before :when',
        'seller' => 'The load is on the way. The driver has until :when',
        'buyer' => 'The load is on the way. It should arrive before :when',
    ],
    'arrived' => [
        'buyer' => 'Give the driver one code before :when',
        'buyer_open' => 'Give the driver one code when you have counted the bags',
        'carrier' => 'Ask the farmer for a code after they check the load',
    ],
    'rejected_in_return_transit' => [
        'carrier' => 'Take the load back to the depot before :when',
        'seller' => 'The farmer rejected the load. It is coming back to the depot',
    ],
    'return_at_origin' => [
        'seller' => 'Collect the load at the depot, or contest it, before :when',
        'origin' => 'Hold the load until the feed mill collects it',
    ],
    'disputed_pending_resolution' => [
        'resolver' => 'Decide how the held money is split. The clocks are stopped',
    ],
];
