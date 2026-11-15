<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** No emoji in views or language files (R19.7). Naira, minus and ellipsis are not emoji. */
final class EmojiLint
{
    private const PATTERN = '/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}]/u';

    /** @return list<string> */
    public static function violations(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $m);

        return $m[0];
    }

    /** @return list<string> "path: character" for each emoji under $dir */
    public static function scanDirectory(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && preg_match('/\.(php|html|js|css)$/', $file->getFilename())) {
                foreach (self::violations((string) file_get_contents($file->getPathname())) as $v) {
                    $out[] = $file->getPathname().': '.$v;
                }
            }
        }

        return $out;
    }
}
