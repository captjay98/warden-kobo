<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\BankIdentityInterface;
use App\Models\LandlordKycCheck;
use App\Services\Banks\BankDirectory;
use WardenKobo\Clock\Clocks;

/**
 * NUBAN + name match for a landlord (MG-R4.1). The match itself is the interface's job; this service also lands the
 * append-only-evidence row the LandlordApprovalCondition re-checks at commit time (design §4.1). The sandbox driver keeps
 * the word `verified` (its honesty label says it is a fixture); the live driver only matched the bank's name, so its row
 * says `bank_name_matched` and carries no NIN time (realism R-03). The payout account itself is saved by the package
 * `Accounts` service; this never writes `wk_payout_accounts`.
 */
final class BankIdentityService
{
    /** What to do when the account name is not the member's own name (screen 04). */
    public const NAME_MISMATCH_NEXT_STEP = 'This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves.';

    /** What to do when another member already saved this account (one payout account belongs to one member). */
    public const ACCOUNT_TAKEN_NEXT_STEP = 'This account is already saved by another member. Use an account of your own, or ask the other member to remove it first.';

    public function __construct(
        private readonly BankIdentityInterface $identity,
        private readonly BankDirectory $banks,
    ) {}

    /**
     * The name on the account and whether it is the member's own registered name (titles, order and initials aside). Records nothing.
     *
     * @return array{account_name: string, bank: string, bank_name: string, account_number_masked: string, name_matches_profile: bool, name_match: string, next_step: string|null}
     */
    public function resolve(string $bank, string $accountNumber, string $memberName): array
    {
        $name = $this->identity->resolveName($bank, $accountNumber);
        $matches = NameMatcher::matches($name, $memberName);

        return [
            'account_name' => $name,
            'bank' => strtolower(trim($bank)),
            'bank_name' => $this->banks->name($bank),
            'account_number_masked' => '••••••'.substr($accountNumber, -4),
            'name_matches_profile' => $matches,
            'name_match' => $matches ? 'matched' : 'mismatch',
            'next_step' => $matches ? null : self::NAME_MISMATCH_NEXT_STEP,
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
        string $idKind = 'nin',
    ): LandlordKycCheck {
        $result = $this->identity->verify($bank, $accountNumber, $nin, $expectedName, $idKind);
        $sandbox = $result->provider === 'sandbox';
        $this->assertNotAnotherMembers($workspaceId, $userId, $bank, $accountNumber); // after the name check, so a stranger learns nothing about an account

        return LandlordKycCheck::query()->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'payout_account_id' => $payoutAccountId,
            'bank' => $result->bank,
            'account_number_masked' => $result->accountNumberMasked,
            'account_number_hash' => $result->accountNumberHash,
            'account_name' => $result->accountName,
            'nin_verified_at' => $sandbox ? Clocks::forWorkspace($workspaceId)->now() : null,
            'provider' => $result->provider,
            'id_kind' => $result->idKind,
            'status' => $sandbox ? 'verified' : 'bank_name_matched',
        ]);
    }

    /**
     * One payout account belongs to one member: the same bank and number cannot be saved by a second. Reads this app's own
     * evidence rows (the package's payout table is never read or written here): a member's CURRENT account is the one on their
     * latest matched check, and the bank as sent, its code and its old key all count as the same bank.
     * shortcut: an account saved outside this endpoint (a seeder, the package) has no row here and is not seen; two simultaneous
     * saves by two members could both pass. Upgrade with a unique index on the package's fingerprint when it is next opened.
     *
     * @throws BankIdentityRefusedException
     */
    private function assertNotAnotherMembers(int $workspaceId, int $userId, string $bank, string $accountNumber): void
    {
        $code = $this->banks->codeFor($bank);
        $hash = hash('sha256', (string) preg_replace('/\D/', '', $accountNumber));
        $rows = LandlordKycCheck::query()->where('workspace_id', $workspaceId)->where('account_number_hash', $hash)
            ->where('user_id', '!=', $userId)->whereIn('status', LandlordKycCheck::MATCHED_STATUSES)
            ->whereNotExists(fn ($q) => $q->from('landlord_kyc_checks as newer')->whereColumn('newer.user_id', 'landlord_kyc_checks.user_id')
                ->whereIn('newer.status', LandlordKycCheck::MATCHED_STATUSES)->whereColumn('newer.id', '>', 'landlord_kyc_checks.id'))
            ->pluck('bank');

        if ($rows->contains(fn (string $other): bool => $this->banks->codeFor($other) === $code)) {
            throw new BankIdentityRefusedException('account_taken', 'this account is already saved by another member');
        }
    }
}
