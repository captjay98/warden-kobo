<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Finds PHP that writes a file by itself (10.6e). The Lambda file system is read-only except /tmp, so application code leaves
 * files to the framework (storage path under /tmp), S3, the database and stderr. Test helper.
 */
final class WriteScan
{
    private const CALLS = '/(?<![>:\w$])(file_put_contents|fputcsv|fputs|fwrite|mkdir|touch|tempnam|unlink|rename|rmdir|chmod|symlink|copy|move_uploaded_file)\s*\(/';

    private const FOPEN_WRITE = '/(?<![>:\w$])fopen\s*\(\s*([\'"])(?!php:\/\/(stderr|stdout|output|memory|temp))[^\'"]*\1\s*,\s*[\'"][waxc]/';

    /**
     * @param  list<string>  $allow  paths relative to `$path`
     * @return list<string> "file:line: code" for each write found
     */
    public static function offenders(string $path, array $allow = []): array
    {
        $files = [];
        if (is_file($path)) {
            $files = [$path];
        } elseif (is_dir($path)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $f) {
                if (str_ends_with((string) $f, '.php')) {
                    $files[] = (string) $f;
                }
            }
        }
        $found = [];
        foreach ($files as $file) {
            $relative = ltrim(str_replace($path, '', $file), '/');
            if (in_array($relative, $allow, true)) {
                continue;
            }
            foreach (preg_split('/\R/', (string) file_get_contents($file)) ?: [] as $i => $line) {
                $trim = ltrim($line);
                if (str_starts_with($trim, '//') || str_starts_with($trim, '*') || str_starts_with($trim, '/*') || str_starts_with($trim, '#')) {
                    continue;
                }
                if (preg_match(self::CALLS, $line) === 1 || preg_match(self::FOPEN_WRITE, $line) === 1) {
                    $found[] = $file.':'.($i + 1).': '.trim($line);
                }
            }
        }

        return $found;
    }
}
