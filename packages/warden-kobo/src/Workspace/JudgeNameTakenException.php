<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;

final class JudgeNameTakenException extends RuntimeException
{
    public function __construct(string $message = 'That judge name is already taken.')
    {
        parent::__construct($message);
    }
}
