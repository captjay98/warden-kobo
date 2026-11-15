<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use WardenKobo\Money\Money;

final class PayoutResult
{
    public function __construct(
        public readonly string $payoutId,
        public readonly string $reference,
        public readonly Money $amount,
        public readonly string $status,
    ) {}
}
