<?php

declare(strict_types=1);

namespace WardenKobo\Money;

/**
 * Naira text typed by a person -> integer kobo. String and integer operations only.
 *
 * Accepts an optional leading naira sign, plain digits or digits with correct
 * thousands commas (groups of three), and at most two decimal digits.
 * Anything else is refused, and an amount that does not fit in integer kobo is
 * refused as "amount too large" by comparing digit strings, before any integer
 * conversion. It is never capped.
 */
final class NairaInput
{
    private const SIGN = '₦';

    private const PATTERN = '/\A(?<whole>\d{1,3}(?:,\d{3})+|\d+)(?:\.(?<frac>\d{1,2}))?\z/';

    public static function parse(string $input): int
    {
        $text = trim($input);

        if (str_starts_with($text, self::SIGN)) {
            $text = substr($text, strlen(self::SIGN));
        }

        if (preg_match(self::PATTERN, $text, $m) !== 1) {
            throw new InvalidNairaInputException(
                'Enter an amount like 147750 or ₦147,750.50: digits, commas only as thousands separators, at most 2 decimals.',
            );
        }

        $whole = ltrim(str_replace(',', '', $m['whole']), '0');
        $whole = $whole === '' ? '0' : $whole;
        $frac = str_pad($m['frac'] ?? '', 2, '0', STR_PAD_RIGHT);

        self::assertFits($whole, $frac);

        return (int) $whole * 100 + (int) $frac;
    }

    /** Compares digit strings against PHP_INT_MAX kobo; $whole has no leading zeros, $frac is two digits. */
    private static function assertFits(string $whole, string $frac): void
    {
        $maxNaira = (string) intdiv(PHP_INT_MAX, 100);
        $maxFrac = str_pad((string) (PHP_INT_MAX % 100), 2, '0', STR_PAD_LEFT);

        $order = strlen($whole) <=> strlen($maxNaira);
        if ($order === 0) {
            $order = strcmp($whole, $maxNaira) <=> 0;
        }
        if ($order === 0) {
            $order = strcmp($frac, $maxFrac) <=> 0;
        }

        if ($order > 0) {
            throw new InvalidNairaInputException('Refused: amount too large for integer kobo; enter a smaller amount.');
        }
    }
}
