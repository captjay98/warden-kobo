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

    /**
     * The light (default) values only: dark overrides, in the explicit dark block or the system-default media block, are left out.
     *
     * @return array<string, string>
     */
    public static function values(string $css): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        $css = (string) preg_replace(self::SYSTEM_DARK, '', $css);
        $css = (string) preg_replace(self::EXPLICIT_DARK, '', $css);

        return self::parse($css);
    }

    /** @return array<string, string> the tokens `:root[data-theme="dark"]` overrides (empty when the theme has no dark block) */
    public static function darkValues(string $css): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);

        return preg_match(self::EXPLICIT_DARK, $css, $m) === 1 ? self::parse($m[1]) : [];
    }

    /** @return array<string, string> the tokens the `prefers-color-scheme: dark` block overrides when no theme was chosen */
    public static function systemDarkValues(string $css): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);

        return preg_match(self::SYSTEM_DARK, $css, $m) === 1 ? self::parse($m[1]) : [];
    }

    private const EXPLICIT_DARK = '~:root\[data-theme=["\']dark["\']\]\s*\{([^{}]*)\}~';

    private const SYSTEM_DARK = '~@media\s*\(prefers-color-scheme:\s*dark\)\s*\{\s*:root:not\(\[data-theme\]\)\s*\{([^{}]*)\}\s*\}~';

    /** @return array<string, string> */
    private static function parse(string $css): array
    {
        preg_match_all('/(--[a-z0-9-]+)\s*:\s*([^;}]*)/', $css, $m, PREG_SET_ORDER);
        $out = [];
        foreach ($m as $row) {
            $out[$row[1]] = trim(preg_replace('/\s+/', ' ', $row[2]) ?? '');
        }

        return $out;
    }
}
