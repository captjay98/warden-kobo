<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The boundary test of design 18.1: the package holds structure, never a look. Finds hex colours, rgb/hsl functions, CSS
 * named colours used as values, literal font families and @font-face. Token use (`var(--wk-*)`) is the only way in.
 */
final class NoLookScanner
{
    private const NAMED = [
        'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink', 'brown', 'black', 'white', 'gray', 'grey', 'cyan', 'magenta',
        'navy', 'teal', 'maroon', 'olive', 'lime', 'aqua', 'silver', 'gold', 'indigo', 'violet', 'crimson', 'coral', 'salmon',
        'beige', 'ivory', 'khaki', 'tan', 'turquoise', 'lavender', 'fuchsia', 'tomato', 'orchid', 'plum', 'chocolate',
    ];

    private const COLOUR_PROPS = 'color|background|background-color|border|border-color|border-top|border-right|border-bottom|border-left|outline|outline-color|fill|stroke|stop-color|flood-color|box-shadow|text-shadow|caret-color|accent-color';

    /** @return list<string> each offending snippet */
    public static function violations(string $text): array
    {
        $found = [];
        $names = implode('|', self::NAMED);
        $props = self::COLOUR_PROPS;
        $patterns = [
            '/(?<=[:\s,])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})(?![0-9a-zA-Z_-])/',
            '/\b(?:fill|stroke|color|stop-color|flood-color)=["\']#[0-9a-fA-F]{3,8}["\']/',
            '/\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch)\(/i',
            "/(?<![-\\w])(?:{$props})\\s*[:=]\\s*[\"']?[^;}\"'>]*(?<![-\\w])(?:{$names})(?![-\\w(])/i",
            '/font-family\s*:\s*(?!var\(|inherit|initial|unset)/i',
            '/@font-face/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $m) > 0) {
                array_push($found, ...$m[0]);
            }
        }

        return $found;
    }

    /** @return list<string> "relative/path: snippet" for each violation under $dir (views, CSS, JS, SVG) */
    public static function scanDirectory(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $out = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile() || ! preg_match('/\.(php|css|js|svg|html)$/', $file->getFilename())) {
                continue;
            }
            foreach (self::violations((string) file_get_contents($file->getPathname())) as $v) {
                $out[] = substr($file->getPathname(), strlen($dir) + 1).': '.$v;
            }
        }

        return $out;
    }
}
