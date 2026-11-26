<?php

declare(strict_types=1);

namespace App\Services\Verification;

/** A NUBAN + NIN name match was refused (unknown bank, bad NUBAN, or the names do not match). */
final class BankIdentityRefusedException extends VerificationRefusedException
{
    public function __construct(string $reason = 'bank_identity_unmatched', string $detail = '')
    {
        parent::__construct($reason, $detail);
    }
}
