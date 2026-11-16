<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

use WardenKobo\Ui\ThemeContract;

/**
 * WCAG 2.2 AA check of an app's theme.css (design 18.8). Parses the token values, resolves each foreground and background
 * pair the package components use, and reports every pair under 4.5:1. An app whose brand colour is a light yellow is checked as a fill with
 * `--wk-ink` on top (`brandIsFill: true`), never as text on a light ground.
 */
final class ThemeContrast
{
    public const MIN_TEXT = 4.5;

    /** @return list<string> one message per failing or unresolvable pair; empty when the theme passes */
    public static function failures(string $css, bool $brandIsFill, bool $dark = false): array
    {
        // `dark: true` checks the pairs as the dark theme overrides them (the light values fill any token it leaves alone).
        $tokens = $dark ? ThemeContract::darkValues($css) + ThemeContract::values($css) : ThemeContract::values($css);
        $pairs = [
            ['--wk-ink', '--wk-bg'], ['--wk-ink', '--wk-surface'], ['--wk-muted', '--wk-surface'],
            ['--wk-ok', '--wk-ok-soft'], ['--wk-warn', '--wk-warn-soft'], ['--wk-danger', '--wk-danger-soft'],
            ['--wk-accent', '--wk-accent-soft'], ['--wk-accent', '--wk-surface'],
        ];
        array_push($pairs, ...($brandIsFill
            ? [['--wk-ink', '--wk-brand'], ['--wk-ink', '--wk-brand-soft']]
            : [['--wk-brand', '--wk-surface'], ['--wk-brand', '--wk-brand-soft']]));

        $out = [];
        foreach ($pairs as [$fg, $bg]) {
            $a = self::hex($tokens[$fg] ?? '');
            $b = self::hex($tokens[$bg] ?? '');
            if ($a === null || $b === null) {
                $out[] = "{$fg} on {$bg}: cannot resolve both tokens to a hex colour";

                continue;
            }
            $ratio = self::ratio($a, $b);
            if ($ratio < self::MIN_TEXT) {
                $out[] = sprintf('%s on %s: %.2f:1, needs %.1f:1', $fg, $bg, $ratio, self::MIN_TEXT);
            }
        }

        return $out;
    }

    public static function ratio(string $hexA, string $hexB): float
    {
        $la = self::luminance($hexA);
        $lb = self::luminance($hexB);
        [$hi, $lo] = $la >= $lb ? [$la, $lb] : [$lb, $la];

        return ($hi + 0.05) / ($lo + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $c = self::hex($hex) ?? throw new \InvalidArgumentException("Not a hex colour: {$hex}");
        [$r, $g, $b] = array_map(function (string $pair): float {
            $v = hexdec($pair) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($c, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** Normalise #rgb or #rrggbb to #rrggbb; null for anything else. */
    private static function hex(string $value): ?string
    {
        $value = strtolower(trim($value));
        if (preg_match('/^#([0-9a-f]{3})$/', $value, $m)) {
            return '#'.implode('', array_map(fn (string $c): string => $c.$c, str_split($m[1])));
        }

        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : null;
    }
}
