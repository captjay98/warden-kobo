<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/** The screen a role opens for a deal in a given state (design 20.7): a route name from `config/roles.php`, else the role's default. */
final class RoleScreens
{
    public static function route(string $role, string $state): string
    {
        $screens = config("roles.{$role}.screen");
        if (! is_array($screens) || ! isset($screens['default'])) {
            throw new InvalidArgumentException("No screen for role '{$role}' in config/roles.php.");
        }

        return (string) ($screens[$state] ?? $screens['default']);
    }
}
