<?php

declare(strict_types=1);

namespace WardenKobo\Kobo;

/** Collects the legs of one posting. Kobo::run validates and writes them as one unit. */
final class LedgerTx
{
    /** @var list<array{account_id: int, direction: string, amount_minor: int}> */
    private array $legs = [];

    public function debit(int $accountId, int $amountMinor): void
    {
        $this->legs[] = ['account_id' => $accountId, 'direction' => 'debit', 'amount_minor' => $amountMinor];
    }

    public function credit(int $accountId, int $amountMinor): void
    {
        $this->legs[] = ['account_id' => $accountId, 'direction' => 'credit', 'amount_minor' => $amountMinor];
    }

    /** @return list<array{account_id: int, direction: string, amount_minor: int}> */
    public function legs(): array
    {
        return $this->legs;
    }
}
