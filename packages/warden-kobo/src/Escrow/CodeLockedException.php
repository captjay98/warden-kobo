<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use RuntimeException;

/** Five wrong codes in a row: code entry is locked until `$until` (R7.2). */
final class CodeLockedException extends RuntimeException
{
    public function __construct(public readonly CarbonImmutable $until)
    {
        parent::__construct('Too many wrong codes. Try again later.');
    }
}
