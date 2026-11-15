<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class TooManyAttemptsException extends RuntimeException
{
    public function __construct(string $message = 'Too many attempts. Try again in a minute.')
    {
        parent::__construct($message);
    }
}
