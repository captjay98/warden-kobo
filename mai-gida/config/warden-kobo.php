<?php

declare(strict_types=1);

// MaiGida additions to packages/warden-kobo config/warden-kobo.php.
return [
    // A tenant pays days or weeks after the landlord locks the deed, so a MaiGida deed stays open 14 days (the package
    // default is 24 hours). The payment account is still capped at the deed's end.
    'draft_ttl_hours' => (int) env('MAIGIDA_DEED_HOURS', 336),

    'staff' => [
        ['name' => 'Verification Desk', 'phone' => '08030000301', 'password_env' => 'STAFF_PASSWORD_ORIGIN', 'grants' => [['role' => 'origin', 'scope' => 'kaduna']]],
        ['name' => 'Handover Desk', 'phone' => '08030000302', 'password_env' => 'STAFF_PASSWORD_DESTINATION', 'grants' => [['role' => 'destination', 'scope' => 'kaduna']]],
        ['name' => 'MaiGida Dispute Resolver', 'phone' => '08030000303', 'password_env' => 'STAFF_PASSWORD_RESOLVER', 'grants' => [['role' => 'resolver']]],
    ],
];
