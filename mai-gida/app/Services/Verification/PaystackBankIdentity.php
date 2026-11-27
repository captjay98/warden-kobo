<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\BankIdentityInterface;
use App\Services\Banks\BankDirectory;
use Illuminate\Support\Facades\Http;

/**
 * Live bank-identity adapter (design §6): Paystack Resolve Account plus a name match against the typed name. It does NOT
 * look the NIN or BVN up at any provider (realism R-03), so the result is "bank name matched" and never "NIN verified".
 * Never the default; refuses loudly when unconfigured rather than ever asserting a match.
 */
final class PaystackBankIdentity implements BankIdentityInterface
{
    public function __construct(private readonly BankDirectory $banks) {}

    public function resolveName(string $bank, string $accountNumber): string
    {
        $secret = (string) config('mai-gida.paystack.secret_key');
        if ($secret === '') {
            throw new BankIdentityRefusedException('paystack_unconfigured', 'the Paystack live adapter has no secret key; use the sandbox driver.');
        }

        $digits = (string) preg_replace('/\D/', '', $accountNumber);
        if (strlen($digits) !== 10) {
            throw new BankIdentityRefusedException('nuban_invalid', 'a NUBAN is exactly ten digits');
        }

        $bankCode = $this->banks->codeFor($bank);
        if ($bankCode === null) {
            throw new BankIdentityRefusedException('bank_unknown', "'{$bank}' is not a bank code");
        }

        $response = Http::withToken($secret)->get(
            (string) config('mai-gida.paystack.base_url', 'https://api.paystack.co').'/bank/resolve',
            ['account_number' => $digits, 'bank_code' => $bankCode],
        );

        if (! $response->successful() || $response->json('status') !== true) {
            throw new BankIdentityRefusedException('bank_identity_unmatched', 'Paystack could not resolve this NUBAN');
        }

        return (string) $response->json('data.account_name', '');
    }

    public function verify(string $bank, string $accountNumber, string $nin, string $expectedName, string $idKind = 'nin'): BankIdentity
    {
        $accountName = $this->resolveName($bank, $accountNumber);
        $digits = (string) preg_replace('/\D/', '', $accountNumber);
        if (! NameMatcher::matches($accountName, $expectedName)) {
            throw new BankIdentityRefusedException('name_mismatch', 'the account name does not match the name you gave');
        }

        return new BankIdentity(
            bank: strtolower(trim($bank)),
            accountNumberMasked: '••••••'.substr($digits, -4),
            accountNumberHash: hash('sha256', $digits),
            accountName: $accountName,
            nin: $nin,
            matched: true,
            provider: 'paystack',
            idKind: $idKind,
        );
    }
}
