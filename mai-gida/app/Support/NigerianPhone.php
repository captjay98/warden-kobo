<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A Nigerian mobile number the way MaiGida stores it (realism R-13): `+234` and ten digits, the first two of them 70, 80, 81,
 * 90 or 91. People type `0803 442 1908`, `+234 803 442 1908`, `234803...` and the common slip `+2340803...`; all four become
 * `+2348034421908`. Anything else is returned as typed, so validation can refuse it with a plain message.
 */
final class NigerianPhone
{
    public const MESSAGE = 'Enter a Nigerian mobile number, like 0803 442 1908.';

    public static function normalize(string $typed): string
    {
        $clean = (string) preg_replace('/[\s\-().]/', '', $typed);
        if (preg_match('/^\+?\d+$/', $clean) !== 1) {
            return $typed;
        }
        $plus = $clean[0] === '+';
        $digits = ltrim($clean, '+');

        if (str_starts_with($digits, '234')) {
            $national = substr($digits, 3);
        } elseif ($plus) {
            return $typed; // another country's number
        } else {
            $national = $digits;
        }

        return '+234'.(str_starts_with($national, '0') ? substr($national, 1) : $national);
    }

    public static function isValid(string $normalized): bool
    {
        return preg_match('/^\+234(?:70|80|81|90|91)\d{8}$/', $normalized) === 1;
    }

    /** A validation rule for a field the request has already normalised. */
    public static function rule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! self::isValid($value)) {
                $fail(self::MESSAGE);
            }
        };
    }
}
