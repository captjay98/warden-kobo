<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use InvalidArgumentException;

/**
 * Builds an app's inline SVG sprite (`partials/icons.blade.php`) from the Lucide set (ISC; the npm dev dependency lucide-static carries the licence).
 * The package ships no icon artwork: it reads the source directory it is given (design 18.2).
 */
final class SpriteBuilder
{
    /** @param list<string> $names */
    public static function build(array $names, string $sourceDir): string
    {
        $symbols = '';
        foreach (array_values(array_unique($names)) as $name) {
            $file = rtrim($sourceDir, '/')."/{$name}.svg";
            if (! preg_match('/^[a-z0-9-]+$/', $name) || ! is_file($file)) {
                throw new InvalidArgumentException("Icon '{$name}' is not in {$sourceDir}.");
            }
            if (! preg_match('~<svg\b[^>]*>(.*)</svg>~s', (string) file_get_contents($file), $m)) {
                throw new InvalidArgumentException("Icon '{$name}' is not an SVG.");
            }
            $inner = trim((string) preg_replace('/\s+/', ' ', $m[1]));
            $symbols .= "<symbol id=\"i-{$name}\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\">{$inner}</symbol>\n";
        }

        return "{{-- Built by bin/build-sprite from Lucide (ISC). Do not edit. --}}\n<svg xmlns=\"http://www.w3.org/2000/svg\" class=\"wk-sprite\" aria-hidden=\"true\" focusable=\"false\" style=\"display:none\">\n{$symbols}</svg>\n";
    }

    /**
     * @param  list<string>  $dirs
     * @return list<string> every icon the views under $dirs use
     */
    public static function namesIn(array $dirs): array
    {
        return IconLint::used($dirs);
    }
}
