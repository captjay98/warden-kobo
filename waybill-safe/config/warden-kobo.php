<?php

declare(strict_types=1);

// What this app adds to the package's config/warden-kobo.php (the rest merges in from the package).
return [
    // The sample staff of R28.7, created in the live workspace by `php artisan warden:staff` on every deploy. A password comes
    // from the named environment variable (an SSM secret on the deploy); an account that exists is never changed.
    'staff' => [
        ['name' => 'Jibowu Park Staff', 'phone' => '08030000101', 'password_env' => 'STAFF_PASSWORD_ORIGIN', 'grants' => [['role' => 'origin', 'scope' => 'jibowu']]],
        ['name' => 'Kawo Park Staff', 'phone' => '08030000102', 'password_env' => 'STAFF_PASSWORD_DESTINATION', 'grants' => [['role' => 'destination', 'scope' => 'kawo']]],
        ['name' => 'Dispute Resolver', 'phone' => '08030000103', 'password_env' => 'STAFF_PASSWORD_RESOLVER', 'grants' => [['role' => 'resolver']]],
    ],
];
