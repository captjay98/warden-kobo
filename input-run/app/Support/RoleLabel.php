<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/** The display label of a neutral role (R3.3). Views never spell a role name themselves. */
final class RoleLabel
{
    public static function for(string $role): string
    {
        $label = config("roles.{$role}.label");
        if (! is_string($label) || $label === '') {
            throw new InvalidArgumentException("No label for role '{$role}' in config/roles.php.");
        }

        return $label;
    }
}
