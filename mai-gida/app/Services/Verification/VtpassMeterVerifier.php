<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\MeterVerifierInterface;
use Illuminate\Support\Facades\Http;

/**
 * Live meter adapter (design §6): VTpass `POST /api/merchant-verify`. Never the default; selected by config
 * when the workspace runs live. Refuses loudly when credentials are absent rather than ever guessing a holder.
 */
final class VtpassMeterVerifier implements MeterVerifierInterface
{
    /** @var array<string, string> MaiGida DisCo keys to the VTpass serviceID. */
    private const SERVICE_IDS = [
        'kaduna-electric' => 'kaduna-electric',
        'abuja-electric' => 'abuja-electric',
        'ikeja-electric' => 'ikeja-electric',
        'eko-electric' => 'eko-electric',
    ];

    public function verify(string $disco, string $meterNumber): MeterVerification
    {
        $merchantKey = (string) config('mai-gida.vtpass.merchant_key');
        $apiKey = (string) config('mai-gida.vtpass.api_key');
        if ($merchantKey === '' || $apiKey === '') {
            throw new MeterVerificationRefusedException('vtpass_unconfigured', 'the VTpass live adapter has no credentials; use the sandbox driver.');
        }

        $serviceId = self::SERVICE_IDS[strtolower(trim($disco))] ?? null;
        if ($serviceId === null) {
            throw new MeterVerificationRefusedException('disco_unknown', "no VTpass serviceID for DisCo '{$disco}'");
        }

        $response = Http::withHeaders([
            'api-key' => $apiKey,
            'secret-key' => (string) config('mai-gida.vtpass.secret_key'),
        ])->asForm()->post((string) config('mai-gida.vtpass.base_url', 'https://vtpass.com/api').'/merchant-verify', [
            'billersCode' => SandboxMeterVerifier::normalizeMeter($meterNumber),
            'serviceID' => $serviceId,
            'type' => 'prepaid',
        ]);

        if (! $response->successful() || ($response->json('code') !== '000')) {
            throw new MeterVerificationRefusedException('meter_unverified', 'VTpass did not confirm this meter');
        }

        /** @var array<string, mixed> $content */
        $content = (array) $response->json('content', []);

        return new MeterVerification(
            disco: (string) ($content['disco'] ?? $serviceId),
            meterNumber: SandboxMeterVerifier::normalizeMeter($meterNumber),
            customerName: (string) ($content['Customer_Name'] ?? ''),
            address: (string) ($content['Address'] ?? ''),
            provider: 'vtpass',
        );
    }
}
