<?php

declare(strict_types=1);

// MaiGida additions to packages/warden-kobo config/warden-kobo.php.
return [
    'staff' => [
        ['name' => 'Verification Desk', 'phone' => '08030000301', 'password_env' => 'STAFF_PASSWORD_ORIGIN', 'grants' => [['role' => 'origin', 'scope' => 'kaduna']]],
        ['name' => 'Handover Desk', 'phone' => '08030000302', 'password_env' => 'STAFF_PASSWORD_DESTINATION', 'grants' => [['role' => 'destination', 'scope' => 'kaduna']]],
        ['name' => 'MaiGida Dispute Resolver', 'phone' => '08030000303', 'password_env' => 'STAFF_PASSWORD_RESOLVER', 'grants' => [['role' => 'resolver']]],
    ],
];
