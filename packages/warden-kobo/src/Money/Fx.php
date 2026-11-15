<?php

declare(strict_types=1);

namespace WardenKobo\Money;

use InvalidArgumentException;

/**
 * Display only. Fixed rate N1,400 = $1, so one cent is 1,400 kobo; half-up in
 * cents via intdiv($kobo + 700, 1400). Integer arithmetic only.
 */
final class Fx
{
    public const LABEL = 'Fixed display rate: ₦1,400 = $1';

    private const KOBO_PER_CENT = 1400;

    /** shortcut: non-negative kobo only; a negative display amount needs its own rule, add one when a screen shows debits in USD. */
    public static function usdCents(int $kobo): int
    {
        if ($kobo < 0) {
            throw new InvalidArgumentException('USD display takes a non-negative kobo amount.');
        }

        $half = intdiv(self::KOBO_PER_CENT, 2);

        if ($kobo > PHP_INT_MAX - $half) {
            throw new MoneyOverflowException('amount overflows integer kobo');
        }

        return intdiv($kobo + $half, self::KOBO_PER_CENT);
    }

    /** $105.54 for 14,775,000 kobo. */
    public static function usdLine(int $kobo): string
    {
        $cents = self::usdCents($kobo);
        $dollars = strrev(implode(',', str_split(strrev((string) intdiv($cents, 100)), 3)));

        return '$' . $dollars . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
