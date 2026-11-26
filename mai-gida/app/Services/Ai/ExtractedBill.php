<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Carbon\CarbonImmutable;

/** Fields the bill extractor lifts from an Option B upload (MG-R9.3b): holder, address and bill date. */
final readonly class ExtractedBill
{
    public function __construct(
        public string $ownerName,
        public string $address,
        public CarbonImmutable $billDate,
    ) {}
}
