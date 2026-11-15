<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use WardenKobo\Money\Money;

final class ChargeResult
{
    /** @param array<string,mixed> $event the webhook-shaped event the processor emits */
    public function __construct(
        public readonly string $chargeId,
        public readonly string $reference,
        public readonly Money $amount,
        public readonly string $status,
        public readonly array $event,
    ) {}
}
