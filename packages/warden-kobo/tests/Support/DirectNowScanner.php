<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Token scanner for direct clock reads: now(), \now(), time(), date(), Carbon::now(),
 * CarbonImmutable::now(), Date::now(), and new DateTime/DateTimeImmutable/Carbon/CarbonImmutable without
 * an argument. Method calls (->now()) and own static methods (static::time()) are not flagged.
 *
 * shortcut: name-based, no alias or dynamic-call resolution ($f = 'time'; $f()), upgrade if that is needed.
 */
final class DirectNowScanner
{
    private const FUNCTIONS = ['now', 'time', 'date'];
    private const STATIC_CLASSES = ['carbon', 'carbonimmutable', 'date'];
    private const DATETIME_CLASSES = ['datetime', 'datetimeimmutable', 'carbon', 'carbonimmutable'];

    /** @return list<string> "file:line: reason" for every file under $dir (missing dir => none) */
    public static function scanDirectory(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                foreach (self::violations((string) file_get_contents($file->getPathname())) as $v) {
                    $found[] = $file->getPathname() . ':' . $v;
                }
            }
        }

        return $found;
    }

    /** @return list<string> "line: reason" */
    public static function violations(string $code): array
    {
        $tokens = array_values(array_filter(
            token_get_all($code),
            static fn ($t) => ! is_array($t) || ! in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
        ));

        $out = [];
        $nameTokens = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];

        foreach ($tokens as $i => $t) {
            if (! is_array($t) || ! in_array($t[0], $nameTokens, true)) {
                continue;
            }

            $name = strtolower(substr(strrchr('\\' . $t[1], '\\'), 1));
            $prev = $tokens[$i - 1] ?? null;
            $next = $tokens[$i + 1] ?? null;
            $afterNext = $tokens[$i + 2] ?? null;
            $prevId = is_array($prev) ? $prev[0] : $prev;

            // new DateTime() / new DateTime without an argument
            if ($prevId === T_NEW && in_array($name, self::DATETIME_CLASSES, true)) {
                if ($next !== '(' || $afterNext === ')') {
                    $out[] = $t[2] . ': new ' . $t[1] . ' without argument';
                }
                continue;
            }

            // plain or fully qualified function call: now(), \time(), date(...)
            if (in_array($name, self::FUNCTIONS, true) && $next === '('
                && ! in_array($prevId, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                $out[] = $t[2] . ': ' . $t[1] . '()';
                continue;
            }

            // Carbon::now(), CarbonImmutable::now(), Date::now()
            if (in_array($name, self::STATIC_CLASSES, true) && is_array($next) && $next[0] === T_DOUBLE_COLON
                && is_array($afterNext) && strtolower($afterNext[1]) === 'now' && ($tokens[$i + 3] ?? null) === '(') {
                $out[] = $t[2] . ': ' . $t[1] . '::now()';
            }
        }

        return $out;
    }
}
