<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\VirtualAccountInterface;
use App\Models\VirtualAccount;

/**
 * Deterministic Sandbox DVA driver (MG-R6.1, design §6): a Wema-bank NUBAN derived from the letting,
 * plus the simulator that fires a signed `charge.success` payload exactly as the live webhook would.
 * Sandbox mode moves zero real money (MG-R6.3).
 */
final class SandboxVirtualAccount implements VirtualAccountInterface
{
    public const BANK_NAME = 'Wema Bank';

    public const ACCOUNT_NAME = 'MAIGIDA HOLDS FBO';

    public function issue(int $workspaceId, int $lettingId, int $expectedMinor, int $attempt = 0): IssuedVirtualAccount
    {
        // Deterministic 10-digit NUBAN-shaped number: the same letting and attempt always get the same account; a fresh attempt gets a new one.
        $serial = ($lettingId * 7919 + $workspaceId * 131 + $attempt * 104_729) % 100_000_000;

        return new IssuedVirtualAccount(
            bankName: self::BANK_NAME,
            accountNumber: '90'.str_pad((string) $serial, 8, '0', STR_PAD_LEFT),
            accountName: self::ACCOUNT_NAME,
            providerRef: 'sandbox-dva-'.$lettingId.($attempt === 0 ? '' : '-'.$attempt),
            provider: 'sandbox',
        );
    }

    /**
     * The sandbox simulator trigger: the exact webhook payload the live Paystack adapter receives,
     * ready to be signed with the workspace webhook secret and posted to the webhook route.
     *
     * @return array<string, mixed>
     */
    public function simulateChargeSuccess(VirtualAccount $va): array
    {
        return $this->simulateTransfer($va, (int) $va->expected_minor, 900_000 + (int) $va->letting_id);
    }

    /**
     * One bank transfer of any amount onto the account (a part payment, an exact one, an over-payment). Each real
     * transfer has its own event id, so a replay of the same id is the only duplicate.
     *
     * @return array<string, mixed>
     */
    public function simulateTransfer(VirtualAccount $va, int $amountMinor, int $eventId): array
    {
        return [
            'event' => 'charge.success',
            'data' => [
                'id' => $eventId,
                'reference' => (string) $va->provider_ref,
                'amount' => $amountMinor, // Paystack amounts are integer kobo already
                'status' => 'success',
            ],
        ];
    }
}
