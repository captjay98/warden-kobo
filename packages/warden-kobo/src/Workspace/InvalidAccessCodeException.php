<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class InvalidAccessCodeException extends RuntimeException
{
    public function __construct(string $message = 'The access code is not right, or none is configured.')
    {
        parent::__construct($message);
    }
}
