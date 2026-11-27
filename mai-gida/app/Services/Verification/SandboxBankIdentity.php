<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\BankIdentityInterface;
use App\Services\Banks\BankDirectory;

/**
 * Deterministic NUBAN + holder-name driver (MG-R4.1, design §6). Six banks keep their old fixtures (Access, GTBank, Zenith,
 * Kuda, UBA, First Bank, by code or by the old key); any other bank code resolves to a name picked from a fixed pool by
 * the code, so a judge can try Opay, Moniepoint or a microfinance bank and get the same name every time. No real bank is asked.
 */
final class SandboxBankIdentity implements BankIdentityInterface
{
    /** @var array<string, string> bank code => the deterministic holder name the NUBAN resolves to. */
    private const FIXTURES = [
        '058' => 'Aisha Bello',
        '044' => 'Chinedu Eze',
        '057' => 'Ngozi Okafor',
        '50211' => 'Ibrahim Musa',
        '033' => 'Folake Adeyemi',
        '011' => 'Yusuf Danjuma',
    ];

    /** Names for every other code: picked by the code, so the same bank always gives the same holder. */
    private const POOL = ['Amina Sani', 'Emeka Nwosu', 'Tunde Bakare', 'Hauwa Garba', 'Sadiq Lawal', 'Blessing Udoh', 'Kelechi Obi', 'Zainab Abdullahi'];

    public function __construct(private readonly BankDirectory $banks) {}

    public function verify(string $bank, string $accountNumber, string $nin, string $expectedName, string $idKind = 'nin'): BankIdentity
    {
        $accountName = $this->resolveName($bank, $accountNumber);
        if (! NameMatcher::matches($accountName, $expectedName)) {
            throw new BankIdentityRefusedException('name_mismatch', 'the account name does not match the NIN/BVN holder');
        }

        $digits = (string) preg_replace('/\D/', '', $accountNumber);

        return new BankIdentity(
            bank: strtolower(trim($bank)),
            accountNumberMasked: '••••••'.substr($digits, -4),
            accountNumberHash: hash('sha256', $digits),
            accountName: $accountName,
            nin: $nin,
            matched: true,
            provider: 'sandbox',
            idKind: $idKind,
        );
    }

    public function resolveName(string $bank, string $accountNumber): string
    {
        $code = $this->banks->codeFor($bank);
        if ($code === null) {
            throw new BankIdentityRefusedException('bank_unknown', "no fixture for bank '{$bank}'");
        }
        if (strlen((string) preg_replace('/\D/', '', $accountNumber)) !== 10) {
            throw new BankIdentityRefusedException('nuban_invalid', 'a NUBAN is exactly ten digits');
        }

        return self::FIXTURES[$code] ?? self::POOL[crc32($code) % count(self::POOL)];
    }
}
