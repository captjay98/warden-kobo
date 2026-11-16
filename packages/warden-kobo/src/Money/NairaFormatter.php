<?php

declare(strict_types=1);

namespace WardenKobo\Money;

/**
 * Display only. Pure integer arithmetic on kobo; no float, no rounding.
 */
final class NairaFormatter
{
    public const USD_LABEL = 'Fixed display rate: ₦1,400 = $1';

    /** ₦1,400 = $1, so 1 cent = 1,400 kobo. */
    private const KOBO_PER_CENT = 1400;

    /** ₦155,000, or ₦2,250.02 when the amount is not a whole naira. */
    public static function format(Money $money): string
    {
        $kobo = $money->minor();
        $negative = $kobo < 0;
        $naira = intdiv($kobo, 100);
        $rest = $kobo % 100;

        if ($negative) {
            $naira = -$naira;
            $rest = -$rest;
        }

        $out = '₦' . self::group($naira);

        if ($rest !== 0) {
            $out .= '.' . str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-' : '') . $out;
    }

    /** Role screens (R19.6): whole naira without decimals, otherwise exactly two, never rounded. */
    public static function forRole(int $kobo): string
    {
        return self::format(Money::kobo($kobo));
    }

    /** Ledger and console tape (R19.6): integer kobo with thousands separators, no naira sign. */
    public static function forLedger(int $kobo): string
    {
        $sign = $kobo < 0 ? '-' : '';

        return $sign.self::group(abs($kobo)).' kobo';
    }

    /** Console drawers other than the tape (Break It): the naira form with the exact ledger unit beside it, ₦155,000 (15,500,000 kobo). */
    public static function forConsole(int $kobo): string
    {
        return self::forRole($kobo).' ('.self::forLedger($kobo).')';
    }

    /** Fixed-rate USD line, half-up in cents: $105.54. */
    public static function usd(Money $money): string
    {
        $kobo = $money->minor();
        $negative = $kobo < 0;
        $cents = intdiv($kobo, self::KOBO_PER_CENT);
        $rest = $kobo % self::KOBO_PER_CENT;

        if ($negative) {
            $cents = -$cents;
            $rest = -$rest;
        }

        if ($rest >= intdiv(self::KOBO_PER_CENT, 2)) {
            $cents++;
        }

        $dollars = intdiv($cents, 100);
        $out = '$' . self::group($dollars) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

        return ($negative && $cents !== 0 ? '-' : '') . $out;
    }

    private static function group(int $n): string
    {
        return strrev(implode(',', str_split(strrev((string) $n), 3)));
    }
}
