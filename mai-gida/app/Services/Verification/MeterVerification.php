<?php

declare(strict_types=1);

namespace App\Services\Verification;

/** The DisCo's answer for a prepaid meter (MG-R4.2a): the registered holder, address and normalized meter number. */
final readonly class MeterVerification
{
    public function __construct(
        public string $disco,
        public string $meterNumber,
        public string $customerName,
        public string $address,
        public string $provider,
    ) {}
}
