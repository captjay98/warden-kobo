<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** A wrong code. The failed attempt was counted before this was thrown (R7.2). */
final class InvalidCodeException extends RuntimeException
{
    public function __construct(public readonly int $attemptsLeft)
    {
        parent::__construct('That code is not right.');
    }
}
