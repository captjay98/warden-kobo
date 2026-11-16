<?php

declare(strict_types=1);

namespace App\Agent;

use RuntimeException;

/** A Bedrock service error with its AWS error code (for example AccessDeniedException). */
final class BedrockError extends RuntimeException
{
    public function __construct(string $message, public readonly string $awsCode = '', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
