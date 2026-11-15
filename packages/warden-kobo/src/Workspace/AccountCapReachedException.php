<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class AccountCapReachedException extends RuntimeException
{
    public function __construct(string $message = 'The maximum number of judge accounts has been reached.')
    {
        parent::__construct($message);
    }
}
