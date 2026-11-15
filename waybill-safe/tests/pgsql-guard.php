<?php

declare(strict_types=1);

// Fails the run unless the test database driver is pgsql (R2.2).
// Order: a real environment variable wins, then DB_CONNECTION in .env.testing.

$driver = getenv('DB_CONNECTION');

if ($driver === false || $driver === '') {
    $driver = '';
    $file = dirname(__DIR__).'/.env.testing';

    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/^\s*DB_CONNECTION\s*=\s*"?([A-Za-z0-9_]+)"?\s*$/', $line, $m) === 1) {
                $driver = $m[1];
            }
        }
    }
}

if ($driver !== 'pgsql') {
    fwrite(STDERR, "Tests must run on PostgreSQL: DB_CONNECTION is '".$driver."', expected 'pgsql'.\n");
    exit(1);
}

exit(0);
