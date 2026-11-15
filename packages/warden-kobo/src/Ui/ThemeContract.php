<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

/** The 20 look tokens every app's theme.css must define (design 18.1), and the two-apps-must-differ check (R19.2). */
final class ThemeContract
{
    public const TOKENS = [
        '--wk-bg', '--wk-surface', '--wk-line', '--wk-ink', '--wk-muted',
        '--wk-brand', '--wk-brand-soft', '--wk-accent', '--wk-accent-soft',
        '--wk-ok', '--wk-ok-soft', '--wk-warn', '--wk-warn-soft', '--wk-danger', '--wk-danger-soft',
        '--wk-font-display', '--wk-font-body', '--wk-font-mono',
        '--wk-radius', '--wk-focus-ring',
    ];

    /** Neutral, status and mono tokens are exempt from the "apps must look different" rule. */
    public const MUST_DIFFER = ['--wk-brand', '--wk-brand-soft', '--wk-accent', '--wk-accent-soft', '--wk-font-display', '--wk-font-body'];

    /** @return list<string> required tokens that are absent, empty, or only appear in a comment */
    public static function missing(string $css): array
    {
        $values = self::values($css);

        return array_values(array_filter(self::TOKENS, fn (string $t): bool => ($values[$t] ?? '') === ''));
    }

    /** @return list<string> brand, accent and heading/body tokens that two apps define identically */
    public static function sharedLook(string $cssA, string $cssB): array
    {
        $a = self::values($cssA);
        $b = self::values($cssB);

        return array_values(array_filter(self::MUST_DIFFER, fn (string $t): bool => ($a[$t] ?? '') !== '' && ($a[$t] ?? null) === ($b[$t] ?? null)));
    }

    /** @return array<string, string> */
    private static function values(string $css): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        preg_match_all('/(--wk-[a-z-]+)\s*:\s*([^;}]*)/', $css, $m, PREG_SET_ORDER);
        $out = [];
        foreach ($m as $row) {
            $out[$row[1]] = trim(preg_replace('/\s+/', ' ', $row[2]) ?? '');
        }

        return $out;
    }
}
