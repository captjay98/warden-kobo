<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

/**
 * "Where the money went" (B5, F3): the credits paid out of a deal's hold, each named by the neutral role that holds that
 * account, read from the deal's own parties (payload refs) and the payer reference, never guessed from an account name.
 * A second carrier credit is the return trip. Display only; each app turns the role into its own label.
 */
final class PayoutRows
{
    /**
     * @param list<array{account: string, direction: string, amount_minor: int}> $tape rows of LedgerTapeQuery::forDeal
     * @param array<string, mixed> $parties the payload's parties (seller, carrier refs)
     * @return list<array{role: 'seller'|'carrier'|'platform'|'refund'|'other', leg: 'outbound'|'return'|null, amount_minor: int}>
     */
    public static function from(array $tape, array $parties, string $payer): array
    {
        $roles = ['party:'.$payer => 'refund'];
        foreach (['seller', 'carrier'] as $role) {
            if (is_string($parties[$role] ?? null) && $parties[$role] !== '') {
                $roles['party:'.$parties[$role]] ??= $role;
            }
        }
        $rows = [];
        foreach ($tape as $row) {
            if ($row['direction'] !== 'credit' || str_starts_with($row['account'], 'hold:')) {
                continue;
            }
            $role = str_starts_with($row['account'], 'platform_fee:') ? 'platform' : ($roles[$row['account']] ?? 'other');
            $rows[] = ['role' => $role, 'leg' => null, 'amount_minor' => (int) $row['amount_minor']];
        }
        $carrier = array_keys(array_filter($rows, fn (array $r): bool => $r['role'] === 'carrier'));
        if (count($carrier) > 1) {
            foreach ($carrier as $i => $k) {
                $rows[$k]['leg'] = $i === 0 ? 'outbound' : 'return';
            }
        }

        return $rows;
    }
}
