<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\VirtualAccountInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Live Paystack Dedicated Virtual Account adapter (MG-R6.1, design §6). Never the default; selected by
 * config when the workspace runs live. Refuses loudly without credentials rather than ever pretending
 * a DVA exists, and verifies the HMAC-SHA512 `charge.success` webhook signature.
 */
final class PaystackVirtualAccount implements VirtualAccountInterface
{
    public function issue(int $workspaceId, int $lettingId, int $expectedMinor, int $attempt = 0): IssuedVirtualAccount
    {
        $secret = (string) config('mai-gida.paystack.secret_key');
        if ($secret === '') {
            throw new RuntimeException('the Paystack live adapter has no credentials; use the sandbox driver.');
        }

        $response = Http::withToken($secret)
            ->post((string) config('mai-gida.paystack.base_url', 'https://api.paystack.co').'/dedicated_account', [
                'preferred_bank' => 'wema-bank',
                // The customer is the workspace-scoped letting: one dedicated NIP account per hold.
                'customer' => "ws{$workspaceId}-letting-{$lettingId}",
                'amount' => $expectedMinor,
            ]);

        if (! $response->successful() || $response->json('status') !== true) {
            throw new RuntimeException('Paystack did not issue a dedicated virtual account for this letting');
        }

        $account = (array) $response->json('data', []);
        $bank = (array) ($account['bank'] ?? []);

        return new IssuedVirtualAccount(
            bankName: (string) ($bank['name'] ?? 'Wema Bank'),
            accountNumber: (string) ($account['account_number'] ?? ''),
            accountName: (string) ($account['account_name'] ?? SandboxVirtualAccount::ACCOUNT_NAME),
            providerRef: (string) ($account['dedicated_account_code'] ?? $account['account_number']),
            provider: 'paystack',
        );
    }

    /** Paystack signs webhooks as HMAC-SHA512 of the raw body with the secret key. */
    public static function verifySignature(string $rawBody, ?string $signature): bool
    {
        $secret = (string) config('mai-gida.payments.webhook_secret');
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature);
    }
}
