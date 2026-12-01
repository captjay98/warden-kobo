<?php

declare(strict_types=1);

// MaiGida's own notices (neutral keys the package Notifier reads first). Simulated SMS: no real message is sent, and no
// notice ever carries a Release or Reject Code (R24.5).
return [
    'landlord_locked' => ':name verified the flat and locked the bank ending :last4. Your rent stays protected until you test the keys.',
    'letting_refunded' => 'All :amount returned to your account. The agent was paid ₦0.',
    'renewal_due' => 'Your tenancy at :place ends on :end. Renew directly at the same rent, :rent, with no agent fee.',
    'transfer_partial' => 'We received :amount for :place. That makes :received so far. Send :remaining more to the same account to finish.',
    'transfer_underpaid' => 'The account for :place closed with only part of the rent paid. The :amount you sent will be returned to you.',
    'transfer_overpaid' => 'You sent more than :place needed. The extra :amount will be returned to you.',
    'transfer_unfundable' => 'Your payment of :amount for :place could not be used, because another tenancy now holds the flat. All :amount will be returned to you.',
    'transfer_late' => 'Your transfer of :amount for :place arrived after the account closed. It will be returned to you.',
    'dispute_message' => 'There is a new message on the dispute for :place. Open the letting to read it. Simulated SMS: no real message is sent.',
    'window_dispatch' => 'Mark the flat ready for :place by :ends. If it is not ready by then, the tenant\'s :amount goes back to them. Simulated SMS: no real message is sent.',
    'window_pickup' => 'Test the keys for :place by :ends, then read out a code. If you do nothing by then, the rent is paid to the landlord. Need more time? You can ask for 48 more hours once. Simulated SMS: no real message is sent.',
    'arrival_notice' => 'The keys for :place are marked ready. Did the keys get handed over? If not, report a problem now. Simulated SMS: no real message is sent.',
    'window_auto_extended' => 'No response from you for :place, so the key test window was extended once, to :ends. Open the letting and test the keys, or report a problem. If you do nothing by then, the rent is paid to the landlord. Simulated SMS: no real message is sent.',
    'window_auto_extended_carrier' => 'No response from the tenant for :place, so the key test window was extended once, to :ends. Ask the tenant to open the app. Simulated SMS: no real message is sent.',
    // Overrides of the package's deal-worded notices (the Notifier passes only :ref, which no notice shows).
    'arrived' => 'The keys to your flat have been handed over. Open the letting to test them. Simulated SMS: no real message is sent.',
    'deadline_dispatch_expired' => 'The flat was not marked ready in time, so the rent has been returned to the tenant.',
    'deadline_transit_expired' => 'The keys were not confirmed in time, so a person will now decide what happens to the rent.',
    'deadline_pickup_expired' => 'The keys were not tested in time, so the rent has been paid to the landlord.',
    'deadline_return_expired' => 'The keys were not handed back in time, so the letting has been settled.',
    'deadline_collection_expired' => 'The keys were not collected back in time, so the rent has been returned to the tenant.',
    'payment_blocked' => 'This letting was stopped because a payout account or the terms changed. The rent is held for a person to review.',
    'dispute_opened' => 'A dispute was opened on this letting. A person will decide it.',
    'dispute_resolved' => 'The dispute on this letting was resolved by a person.',
    'window_pickup_extended' => 'Your extra 48 hours for :place end at :ends. If you do nothing by then, the rent is paid to the landlord. Simulated SMS: no real message is sent.',
];
