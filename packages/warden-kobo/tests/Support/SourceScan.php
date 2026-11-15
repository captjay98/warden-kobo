<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Pure file scanning helpers for the boundary arch tests. */
final class SourceScan
{
    /** @return list<string> absolute paths of files with one of the extensions */
    public static function files(string $dir, array $extensions = ['php']): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $out = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && in_array(strtolower($f->getExtension()), $extensions, true)) {
                $out[] = $f->getPathname();
            }
        }
        sort($out);

        return $out;
    }

    /** @return list<string> "path: pattern" for each file whose text matches */
    public static function matches(array $files, string $pattern): array
    {
        $hits = [];
        foreach ($files as $file) {
            if (preg_match($pattern, (string) file_get_contents($file), $m) === 1) {
                $hits[] = $file . ': ' . $m[0];
            }
        }

        return $hits;
    }
}
