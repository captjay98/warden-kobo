<?php

declare(strict_types=1);

namespace WardenKobo\Money;

use InvalidArgumentException;

/** Fee arithmetic: integer only, half-up, overflow-safe. */
final class Fee
{
    public static function bps(Money $item, int $bps): Money
    {
        if ($bps < 0 || $bps > 10_000) {
            throw new InvalidArgumentException('bps must be between 0 and 10000');
        }

        if ($item->isNegative()) {
            throw new InvalidArgumentException('item price cannot be negative');
        }

        // intdiv(item * bps + 5000, 10000), split so item * bps never overflows.
        $minor = $item->minor();
        $whole = intdiv($minor, 10_000);
        $rest = $minor % 10_000;

        return Money::kobo($whole * $bps + intdiv($rest * $bps + 5_000, 10_000));
    }
}
