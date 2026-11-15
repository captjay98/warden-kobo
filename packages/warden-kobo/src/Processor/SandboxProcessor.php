<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use WardenKobo\Money\Money;

/** Deterministic, synchronous processor: succeeds for any amount above zero. No clock, no randomness. */
final class SandboxProcessor implements ProcessorDriver
{
    public function charge(Money $amount, string $reference): ChargeResult
    {
        $this->guard($amount, $reference, 'charge');

        $chargeId = 'sbx_'.substr(hash('sha256', $reference), 0, 16);

        return new ChargeResult($chargeId, $reference, $amount, 'success', [
            'id' => 'evt_'.$chargeId,
            'type' => 'charge.success',
            'data' => [
                'charge_id' => $chargeId,
                'reference' => $reference,
                'amount_minor' => $amount->minor(),
            ],
        ]);
    }

    public function payout(Money $amount, string $reference, string $accountFingerprint): PayoutResult
    {
        $this->guard($amount, $reference, 'payout');

        return new PayoutResult('sbx_po_'.substr(hash('sha256', $reference), 0, 16), $reference, $amount, 'success');
    }

    private function guard(Money $amount, string $reference, string $what): void
    {
        if ($reference === '') {
            throw new ProcessorException("{$what} reference must not be blank");
        }
        if ($amount->isZero() || $amount->isNegative()) {
            throw new ProcessorException("{$what} amount must be above zero");
        }
    }
}
