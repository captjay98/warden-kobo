<?php

declare(strict_types=1);

// The package's own inbox text. Apps add the notices of their own deals in lang/en/inbox.php (neutral keys).
return [
    'otp' => 'Your verification code is :code. It works once and expires in 10 minutes. Simulated SMS: no real message is sent.',
    'carrier_invite' => ':from added you as a carrier contact. Open your inbox to accept or decline. Simulated SMS: no real message is sent.',
    'arrived' => 'Your delivery for deal :ref has arrived. Your release and reject codes are on the deal page. Simulated SMS: no real message is sent.',
    'deadline_dispatch_expired' => 'Deal :ref was not dispatched in time and has been refunded.',
    'deadline_transit_expired' => 'Deal :ref was not delivered in time and is now with the resolver.',
    'deadline_pickup_expired' => 'Deal :ref was not collected in time and has been released.',
    'deadline_return_expired' => 'Deal :ref was not returned in time and has been settled.',
    'deadline_collection_expired' => 'Deal :ref was not collected back in time and has been refunded.',
    'payment_blocked' => 'Deal :ref was stopped because a payout account or the terms changed. The money is held for the resolver.',
    'dispute_opened' => 'A dispute was opened on deal :ref. A person will decide it.',
    'dispute_resolved' => 'The dispute on deal :ref was resolved by a person.',
];
