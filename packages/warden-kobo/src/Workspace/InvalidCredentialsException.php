<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class InvalidCredentialsException extends RuntimeException
{
    public function __construct(string $message = 'The name or password is not right.')
    {
        parent::__construct($message);
    }
}
