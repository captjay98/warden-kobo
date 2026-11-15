<?php

declare(strict_types=1);

namespace WardenKobo\Demo;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Deliberately wrong wallet for the Break It drawer. A plain UPDATE of the balance:
 * no idempotency key, no lock, no check on who is paid. Never used by Warden, Escrow or Kobo.
 */
final class NaiveWalletService
{
    public const LABELS = ['buyer', 'seller', 'attacker'];

    public function open(int $workspaceId, string $label, int $balanceMinor): int
    {
        if (! in_array($label, self::LABELS, true)) {
            throw new InvalidArgumentException("Unknown wallet label: {$label}");
        }

        return (int) DB::table('naive_wallets')->insertGetId([
            'workspace_id' => $workspaceId,
            'label' => $label,
            'balance_minor' => $balanceMinor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function credit(int $walletId, int $amountMinor): void
    {
        $this->assertAmount($amountMinor);
        $this->update($walletId, '+', $amountMinor);
    }

    public function debit(int $walletId, int $amountMinor): void
    {
        $this->assertAmount($amountMinor);
        $this->update($walletId, '-', $amountMinor);
    }

    /** Moves the amount with no check: pays the same release twice, pays any wallet it is given. */
    public function pay(int $fromWalletId, int $toWalletId, int $amountMinor): void
    {
        $this->debit($fromWalletId, $amountMinor);
        $this->credit($toWalletId, $amountMinor);
    }

    public function balance(int $walletId): int
    {
        $value = DB::table('naive_wallets')->where('id', $walletId)->value('balance_minor');

        if ($value === null) {
            throw new InvalidArgumentException("Unknown wallet: {$walletId}");
        }

        return (int) $value;
    }

    /** @return array<string,int> label => balance_minor, read from the rows */
    public function balances(int $workspaceId): array
    {
        $out = [];

        foreach (DB::table('naive_wallets')->where('workspace_id', $workspaceId)->orderBy('id')->get(['label', 'balance_minor']) as $row) {
            $out[$row->label] = (int) $row->balance_minor;
        }

        return $out;
    }

    private function update(int $walletId, string $sign, int $amountMinor): void
    {
        $sign = $sign === '-' ? '-' : '+';
        $n = DB::update("UPDATE naive_wallets SET balance_minor = balance_minor {$sign} ?, updated_at = ? WHERE id = ?", [$amountMinor, now(), $walletId]);

        if ($n === 0) {
            throw new InvalidArgumentException("Unknown wallet: {$walletId}");
        }
    }

    private function assertAmount(int $amountMinor): void
    {
        if ($amountMinor <= 0) {
            throw new InvalidArgumentException('Amount must be a positive count of kobo.');
        }
    }
}
