<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class AccessClosedException extends RuntimeException
{
    public function __construct(string $message = 'Judge access has closed.')
    {
        parent::__construct($message);
    }
}
