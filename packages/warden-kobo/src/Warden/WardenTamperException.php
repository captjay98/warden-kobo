<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use RuntimeException;

/** A commit-time re-check failed: the payment must not happen (R5.5). `$check` names which one. */
final class WardenTamperException extends RuntimeException
{
    public function __construct(public readonly string $check, string $detail = '')
    {
        parent::__construct(trim("warden tamper check failed: {$check} {$detail}"));
    }
}
