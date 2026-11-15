<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

// Load .env.testing without overriding the real environment, so DB_DATABASE and friends
// can be overridden from the shell (parallel tasks use their own wk_* database).
Dotenv\Dotenv::createImmutable(dirname(__DIR__), '.env.testing')->safeLoad();

foreach ($_ENV as $key => $value) {
    if (is_string($value) && getenv($key) === false) {
        putenv($key.'='.$value);
    }
}
