<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * A member's one sandbox payout account (R21.10): a bank identifier and a 10-digit number, checked against no bank. Only a
 * fingerprint and the last four digits are kept; the full number is never stored.
 */
final class PayoutAccountStore
{
    public const NONE = 'none';

    /** @throws InvalidArgumentException */
    public function save(WkUser $user, string $bank, string $number): void
    {
        $bank = trim($bank);
        $number = trim($number);
        if (preg_match('/^[A-Za-z0-9]{2,10}$/', $bank) !== 1) {
            throw new InvalidArgumentException('Enter the bank code.');
        }
        if (preg_match('/^\d{10}$/', $number) !== 1) {
            throw new InvalidArgumentException('An account number has exactly 10 digits.');
        }
        DB::table('wk_payout_accounts')->updateOrInsert(['user_id' => $user->id], [
            'workspace_id' => $user->workspace_id, 'bank' => $bank, 'last4' => substr($number, -4),
            'fingerprint' => self::fingerprint($bank, $number), 'updated_at' => Clocks::forWorkspace((int) $user->workspace_id)->now()->toIso8601String(),
        ]);
    }

    public function fingerprintFor(int $userId): string
    {
        return (string) (DB::table('wk_payout_accounts')->where('user_id', $userId)->value('fingerprint') ?? self::NONE);
    }

    public function has(int $userId): bool
    {
        return DB::table('wk_payout_accounts')->where('user_id', $userId)->exists();
    }

    public function maskedLabel(int $userId): ?string
    {
        $row = DB::table('wk_payout_accounts')->where('user_id', $userId)->first(['bank', 'last4']);

        // The same shape as a sandbox account ("Sample Bank ••••4417"): the bank, then the masked last four.
        return $row === null ? null : "{$row->bank} ••••{$row->last4}";
    }

    public static function fingerprint(string $bank, string $number): string
    {
        $salt = (string) (config('warden-kobo.accounts.fingerprint_salt') ?: config('app.key'));

        return hash_hmac('sha256', $bank.'|'.$number, $salt);
    }
}
