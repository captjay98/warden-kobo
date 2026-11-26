<?php

declare(strict_types=1);

namespace App\Services\Verification;

use RuntimeException;

/** A property or bank proof was refused. `$reason` is a stable code the API maps to an error envelope. */
class VerificationRefusedException extends RuntimeException
{
    public function __construct(public readonly string $reason, string $detail = '')
    {
        parent::__construct(trim("verification refused: {$reason} {$detail}"));
    }
}
