<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use WardenKobo\Money\Money;

/** The payment processor seam (design section 8). Only the deterministic sandbox ships; no live Paystack. */
interface ProcessorDriver
{
    /** @throws ProcessorException */
    public function charge(Money $amount, string $reference): ChargeResult;

    /**
     * Stub: records a payout request to the account with this fingerprint.
     *
     * @throws ProcessorException
     */
    public function payout(Money $amount, string $reference, string $accountFingerprint): PayoutResult;
}
