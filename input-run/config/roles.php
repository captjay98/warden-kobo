<?php

declare(strict_types=1);

// InputRun's labels for the package's neutral roles (R3.2), how each role is filled (R22.5) and the screen it opens (design 20.7).
// `mode`: self_serve = from sign-up, invited = a phone-bound invite accepted in the inbox, owner = `warden:member` and `warden:grant`.
// The farmer is self-serve (proposer, approver, buyer and, through sign-up, the farm gate); the mill is owner-created and tied to
// a supplier by a `seller` grant; the haulage driver is invited by the mill; the arbiter is owner-assigned.
// `screen`: a route name per deal state, with `default` for every other state. Every label that names a role reads this.
return [
    'proposer' => ['label' => 'AI Buying Agent', 'mode' => 'self_serve', 'screen' => ['default' => 'orders.track']],
    'approver' => ['label' => 'Farmer', 'mode' => 'self_serve', 'screen' => ['default' => 'orders.track', 'drafted' => 'orders.pay', 'arrived' => 'orders.gate']],
    'buyer' => ['label' => 'Farmer', 'mode' => 'self_serve', 'screen' => ['default' => 'orders.track', 'drafted' => 'orders.pay', 'arrived' => 'orders.gate']],
    'seller' => ['label' => 'Feed Mill', 'mode' => 'owner', 'screen' => ['default' => 'orders.track', 'funded' => 'orders.dispatch', 'return_at_origin' => 'orders.collect']],
    'carrier' => ['label' => 'Haulage Truck Driver', 'mode' => 'invited', 'screen' => ['default' => 'orders.job', 'arrived' => 'orders.code']],
    'origin' => ['label' => 'Feed Mill Depot', 'mode' => 'owner', 'screen' => ['default' => 'orders.return']],
    'destination' => ['label' => 'Farm Gate', 'mode' => 'self_serve', 'screen' => ['default' => 'orders.track']],
    'resolver' => ['label' => 'Platform Arbiter', 'mode' => 'owner', 'screen' => ['default' => 'orders.resolve']],
];
