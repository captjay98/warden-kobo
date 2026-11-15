<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Input;

use RuntimeException;

/** An argument the tool does not declare; the message names it and lists what the tool takes. */
final class UnknownFieldException extends RuntimeException
{
    /** @param list<string> $allowed */
    public static function for(string $field, array $allowed): self
    {
        $takes = $allowed === [] ? 'no arguments' : implode(', ', $allowed);

        return new self("Unknown field '{$field}'. This tool takes: {$takes}.");
    }
}
