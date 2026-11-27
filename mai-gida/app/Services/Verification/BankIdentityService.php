<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\BankIdentityInterface;
use App\Models\LandlordKycCheck;
use WardenKobo\Clock\Clocks;

/**
 * NUBAN + NIN/BVN name match for a landlord (MG-R4.1). The match itself is the interface's job; this service
 * also lands the append-only-evidence row the LandlordApprovalCondition re-checks at commit time (design §4.1).
 * The payout account itself is saved by the package `Accounts` service — this never writes `wk_payout_accounts`.
 */
final class BankIdentityService
{
    public function __construct(private readonly BankIdentityInterface $identity) {}

    /**
     * The name on the account and whether it is the member's own registered name (case and spacing aside). Records nothing.
     *
     * @return array{account_name: string, bank: string, account_number_masked: string, name_matches_profile: bool}
     */
    public function resolve(string $bank, string $accountNumber, string $memberName): array
    {
        $name = $this->identity->resolveName($bank, $accountNumber);
        $norm = static fn (string $n): string => (string) preg_replace('/\s+/', ' ', strtolower(trim($n)));

        return [
            'account_name' => $name,
            'bank' => strtolower(trim($bank)),
            'account_number_masked' => '••••••'.substr($accountNumber, -4),
            'name_matches_profile' => $norm($name) === $norm($memberName),
        ];
    }

    public function verifyAndRecord(
        int $workspaceId,
        int $userId,
        string $bank,
        string $accountNumber,
        string $nin,
        string $expectedName,
        ?int $payoutAccountId = null,
    ): LandlordKycCheck {
        $result = $this->identity->verify($bank, $accountNumber, $nin, $expectedName);

        return LandlordKycCheck::query()->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'payout_account_id' => $payoutAccountId,
            'bank' => $result->bank,
            'account_number_masked' => $result->accountNumberMasked,
            'account_number_hash' => $result->accountNumberHash,
            'account_name' => $result->accountName,
            'nin_verified_at' => Clocks::forWorkspace($workspaceId)->now(),
            'provider' => $result->provider,
            'status' => 'verified',
        ]);
    }
}
