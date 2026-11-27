<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Verification\BankIdentity;
use App\Services\Verification\BankIdentityRefusedException;

/**
 * NUBAN resolution + NIN/BVN holder-name match (MG-R4.1). Deterministic in the sandbox; Paystack in live.
 */
interface BankIdentityInterface
{
    /**
     * @throws BankIdentityRefusedException when the bank or NUBAN is invalid, or the names do not match
     */
    public function verify(string $bank, string $accountNumber, string $nin, string $expectedName, string $idKind = 'nin'): BankIdentity;

    /**
     * The name a NUBAN resolves to, before anything is saved (screen 04). Nothing is recorded.
     *
     * @throws BankIdentityRefusedException when the bank or NUBAN is invalid
     */
    public function resolveName(string $bank, string $accountNumber): string;
}
