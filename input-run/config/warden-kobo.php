<?php

declare(strict_types=1);

// What this app adds to the package's config/warden-kobo.php (the rest merges in from the package).
return [
    // The sample staff of R28.7, created in the live workspace by `php artisan warden:staff` on every deploy. A password comes
    // from the named environment variable (an SSM secret on the deploy); an account that exists is never changed.
    'staff' => [
        ['name' => 'Kano Feed Mill Staff', 'phone' => '08030000201', 'password_env' => 'STAFF_PASSWORD_MILL', 'grants' => [['role' => 'seller', 'scope' => ['from' => 'suppliers', 'where' => ['name' => 'Kano Feed Mill'], 'prefix' => 'supplier:']]]],
        ['name' => 'Haulage Truck Driver', 'phone' => '08030000202', 'password_env' => 'STAFF_PASSWORD_HAULAGE', 'grants' => []],
        ['name' => 'Platform Arbiter', 'phone' => '08030000203', 'password_env' => 'STAFF_PASSWORD_ARBITER', 'grants' => [['role' => 'resolver']]],
    ],
];
