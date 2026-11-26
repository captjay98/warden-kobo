<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Verification\MeterVerification;
use App\Services\Verification\MeterVerificationRefusedException;

/**
 * Option A — prepaid electricity meter lookup (MG-R4.2a). Mercury in the sandbox, VTpass in live.
 */
interface MeterVerifierInterface
{
    /**
     * @throws MeterVerificationRefusedException when the DisCo or the meter cannot be verified
     */
    public function verify(string $disco, string $meterNumber): MeterVerification;
}
