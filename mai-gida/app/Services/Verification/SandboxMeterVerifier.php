<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\MeterVerifierInterface;

/**
 * The default meter driver (MG-R4.2a, design §6): deterministic KAEDCO/AEDC/IKEDC/EKEDC fixtures so CI and
 * the sandbox workspace never touch the network. The same meter number always yields the same holder.
 */
final class SandboxMeterVerifier implements MeterVerifierInterface
{
    /** @var array<string, array{disco: string, name: string, address: string}> */
    private const DISCO = [
        'kaduna-electric' => ['disco' => 'KAEDCO', 'name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna'],
        'abuja-electric' => ['disco' => 'AEDC', 'name' => 'Ngozi Okafor', 'address' => 'Plot 7 Wuse II, Abuja'],
        'ikeja-electric' => ['disco' => 'IKEDC', 'name' => 'Chinedu Eze', 'address' => '5 Allen Avenue, Ikeja, Lagos'],
        'eko-electric' => ['disco' => 'EKEDC', 'name' => 'Folake Adeyemi', 'address' => '22 Adeola Odeku, Victoria Island, Lagos'],
    ];

    public function verify(string $disco, string $meterNumber): MeterVerification
    {
        $key = strtolower(trim($disco));
        if (! isset(self::DISCO[$key])) {
            throw new MeterVerificationRefusedException('disco_unknown', "no fixture for DisCo '{$disco}'");
        }

        $normalized = self::normalizeMeter($meterNumber);
        if (strlen($normalized) < 6) {
            throw new MeterVerificationRefusedException('meter_invalid', 'a meter number needs at least six characters');
        }

        $fixture = self::DISCO[$key];

        return new MeterVerification(
            disco: $fixture['disco'],
            meterNumber: $normalized,
            customerName: $fixture['name'],
            address: $fixture['address'],
            provider: 'sandbox',
        );
    }

    /** Strip spaces, hyphens and casing so the fingerprint is stable across how the number is typed. */
    public static function normalizeMeter(string $meterNumber): string
    {
        return (string) preg_replace('/[^0-9A-Za-z]/', '', strtoupper(trim($meterNumber)));
    }
}
