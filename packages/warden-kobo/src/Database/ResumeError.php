<?php

declare(strict_types=1);

namespace WardenKobo\Database;

use Throwable;

/** Is this connection failure what a paused or resuming Aurora cluster produces? Anything else (bad password, no such database) is not. */
final class ResumeError
{
    private const SIGNS = [
        'timeout expired', 'timed out', 'connection refused', 'could not connect', 'server closed the connection unexpectedly',
        'the database system is starting up', 'the database system is resuming', 'connection reset', 'no route to host',
        'terminating connection', '57p03',
    ];

    public static function matches(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());
        // A rejected login or a missing database fails the same way every time: waiting does not help.
        foreach (['password authentication failed', 'does not exist', 'no pg_hba.conf entry', 'syntax error'] as $permanent) {
            if (str_contains($message, $permanent)) {
                return false;
            }
        }
        foreach (self::SIGNS as $sign) {
            if (str_contains($message, $sign)) {
                return true;
            }
        }

        return false;
    }
}
