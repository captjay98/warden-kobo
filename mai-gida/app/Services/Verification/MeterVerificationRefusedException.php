<?php

declare(strict_types=1);

namespace App\Services\Verification;

/** A prepaid-meter lookup was refused (unknown DisCo, malformed meter, or a live adapter that is not configured). */
final class MeterVerificationRefusedException extends VerificationRefusedException
{
    public function __construct(string $reason = 'meter_unverified', string $detail = '')
    {
        parent::__construct($reason, $detail);
    }
}
