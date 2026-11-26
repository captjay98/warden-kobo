<?php

declare(strict_types=1);

namespace App\Services\Handover;

use RuntimeException;

/** A receipt is only issued once a letting is finished: `completed_released` or `resolved` (MG-R7.5). */
final class ReceiptNotDueException extends RuntimeException
{
    public static function becauseState(string $state): self
    {
        return new self("A tenancy receipt is issued for a completed or resolved letting, not one in '{$state}'.");
    }
}
