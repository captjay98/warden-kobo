<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\BankIdentityInterface;

/**
 * Deterministic NUBAN + NIN name-match driver (MG-R4.1, design §6): Access/GTBank/Zenith/Kuda/UBA/FirstBank
 * fixtures. The resolved account name must match the NIN/BVN holder name exactly (case/space-insensitive).
 */
final class SandboxBankIdentity implements BankIdentityInterface
{
    /** @var array<string, string> bank key => the deterministic holder name the NUBAN resolves to. */
    private const BANKS = [
        'gtbank' => 'Aisha Bello',
        'access' => 'Chinedu Eze',
        'zenith' => 'Ngozi Okafor',
        'kuda' => 'Ibrahim Musa',
        'uba' => 'Folake Adeyemi',
        'firstbank' => 'Yusuf Danjuma',
    ];

    public function verify(string $bank, string $accountNumber, string $nin, string $expectedName): BankIdentity
    {
        $key = strtolower(trim($bank));
        if (! isset(self::BANKS[$key])) {
            throw new BankIdentityRefusedException('bank_unknown', "no fixture for bank '{$bank}'");
        }

        $digits = (string) preg_replace('/\D/', '', $accountNumber);
        if (strlen($digits) !== 10) {
            throw new BankIdentityRefusedException('nuban_invalid', 'a NUBAN is exactly ten digits');
        }

        $accountName = self::BANKS[$key];
        if (! self::sameName($accountName, $expectedName)) {
            throw new BankIdentityRefusedException('name_mismatch', 'the account name does not match the NIN/BVN holder');
        }

        return new BankIdentity(
            bank: $key,
            accountNumberMasked: '••••••'.substr($digits, -4),
            accountNumberHash: hash('sha256', $digits),
            accountName: $accountName,
            nin: $nin,
            matched: true,
            provider: 'sandbox',
        );
    }

    public function resolveName(string $bank, string $accountNumber): string
    {
        $key = strtolower(trim($bank));
        if (! isset(self::BANKS[$key])) {
            throw new BankIdentityRefusedException('bank_unknown', "no fixture for bank '{$bank}'");
        }
        if (strlen((string) preg_replace('/\D/', '', $accountNumber)) !== 10) {
            throw new BankIdentityRefusedException('nuban_invalid', 'a NUBAN is exactly ten digits');
        }

        return self::BANKS[$key];
    }

    private static function sameName(string $a, string $b): bool
    {
        $norm = static fn (string $n): string => (string) preg_replace('/\s+/', ' ', strtolower(trim($n)));

        return $norm($a) === $norm($b);
    }
}
