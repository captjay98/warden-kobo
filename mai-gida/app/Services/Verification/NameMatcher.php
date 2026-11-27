<?php

declare(strict_types=1);

namespace App\Services\Verification;

/**
 * Does the name on a bank account belong to the person named on the profile (realism R-02)? Banks write `BELLO MUSA A.`
 * where a member types `Alhaji Musa Bello`, so the compare ignores titles, case, punctuation, order and initials, and
 * accepts when every token of the shorter name is in the longer one, or when at least two tokens are shared.
 * shortcut: spellings (Mohammed / Muhammad) are not folded, so those need the manual review the audit also asks for.
 */
final class NameMatcher
{
    private const TITLES = ['alhaji', 'alhaja', 'hajiya', 'hajia', 'chief', 'dr', 'mallam', 'malam', 'engr', 'engineer', 'barr', 'barrister', 'mrs', 'mr', 'mal'];

    public static function matches(string $accountName, string $profileName): bool
    {
        $a = self::tokens($accountName);
        $b = self::tokens($profileName);
        if ($a === [] || $b === []) {
            return false;
        }

        $shared = count(array_intersect($a, $b));
        $shorter = min(count($a), count($b));

        return $shared >= 2 || $shared === $shorter;
    }

    /** @return list<string> distinct lowercase name tokens, with titles and single-letter initials left out */
    public static function tokens(string $name): array
    {
        $name = mb_strtolower($name);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            static fn (string $t): bool => mb_strlen($t) > 1 && ! in_array($t, self::TITLES, true),
        )));
    }
}
