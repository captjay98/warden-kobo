<?php

declare(strict_types=1);

// WaybillSafe's labels for the package's neutral roles (R3.2), how each role is filled (R22.5) and the screen it opens (design 20.7).
// `mode`: self_serve = from sign-up, invited = a phone-bound invite accepted in the inbox, owner = `warden:member` and `warden:grant`.
// `screen`: a route name per deal state, with `default` for every other state. Every label that names a role reads this.
return [
    'proposer' => ['label' => 'WhatsApp Vendor', 'mode' => 'self_serve', 'screen' => ['default' => 'deals.track']],
    'approver' => ['label' => 'Buyer', 'mode' => 'self_serve', 'screen' => ['default' => 'deals.track', 'drafted' => 'deals.pay', 'arrived' => 'deals.parcel']],
    'buyer' => ['label' => 'Buyer', 'mode' => 'self_serve', 'screen' => ['default' => 'deals.track', 'drafted' => 'deals.pay', 'arrived' => 'deals.parcel']],
    'seller' => ['label' => 'WhatsApp Vendor', 'mode' => 'self_serve', 'screen' => ['default' => 'deals.track', 'funded' => 'deals.dispatch', 'return_at_origin' => 'deals.collect']],
    'carrier' => ['label' => 'Motor Park Driver', 'mode' => 'invited', 'screen' => ['default' => 'deals.arrival', 'arrived' => 'deals.code', 'rejected_in_return_transit' => 'deals.return']],
    'origin' => ['label' => 'Origin Motor Park', 'mode' => 'owner', 'screen' => ['default' => 'deals.return']],
    'destination' => ['label' => 'Destination Motor Park', 'mode' => 'owner', 'screen' => ['default' => 'deals.arrival']],
    'resolver' => ['label' => 'Platform Dispute Resolver', 'mode' => 'owner', 'screen' => ['default' => 'deals.resolve']],
];
