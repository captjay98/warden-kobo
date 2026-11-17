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

    /** The label for use inside a sentence: words are lower-cased, acronyms (all capitals) stay as they are. */
    public static function inSentence(string $role): string
    {
        return implode(' ', array_map(
            fn (string $word): string => $word === strtoupper($word) ? $word : strtolower($word),
            explode(' ', self::for($role)),
        ));
    }
}
