<?php

declare(strict_types=1);

// MaiGida's own notices (neutral keys the package Notifier reads first). Simulated SMS: no real message is sent, and no
// notice ever carries a Release or Reject Code (R24.5).
return [
    'landlord_locked' => ':name verified the flat and locked the bank ending :last4. Your rent stays protected until you test the keys.',
    'letting_refunded' => 'All :amount returned to your account. The agent was paid ₦0.',
    'renewal_due' => 'Your tenancy at :place ends on :end. Renew directly at the same rent, :rent, with no agent fee.',
];
