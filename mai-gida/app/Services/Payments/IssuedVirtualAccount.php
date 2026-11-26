<?php

declare(strict_types=1);

namespace App\Services\Payments;

/** One issued dedicated virtual account, as returned by `VirtualAccountInterface` (design §6). */
final readonly class IssuedVirtualAccount
{
    public function __construct(
        public string $bankName,
        public string $accountNumber,
        public string $accountName,
        public string $providerRef,
        public string $provider,
    ) {}
}
