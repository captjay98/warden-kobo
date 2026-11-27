<?php

declare(strict_types=1);

namespace App\Services\Verification;

/**
 * A bank identity result (MG-R4.1): the resolved NUBAN account name matched against the landlord's name. Only the masked
 * number and a one-way hash of the full number are ever kept. `provider` says who checked: `sandbox` is a fixture, `paystack`
 * resolved the account name but did NOT look the NIN or BVN up anywhere (`idKind` records which of the two was typed).
 */
final readonly class BankIdentity
{
    public function __construct(
        public string $bank,
        public string $accountNumberMasked,
        public string $accountNumberHash,
        public string $accountName,
        public string $nin,
        public bool $matched,
        public string $provider,
        public string $idKind = 'nin',
    ) {}
}
