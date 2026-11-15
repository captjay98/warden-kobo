<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Role-screen views must show naira through forRole() and never print raw kobo or ledger format (R19.6, design 18.3). */
final class RoleViewLint
{
    /** @return list<string> */
    public static function violations(string $blade): array
    {
        $found = [];
        preg_match_all('/\{!!.*?!!\}|\{\{.*?\}\}/s', $blade, $outputs);
        foreach ($outputs[0] as $out) {
            if (str_contains($out, 'forLedger')) {
                $found[] = 'forLedger() in a role view: '.trim($out);
            }
            if (preg_match('/[A-Za-z0-9_\]\)]_minor\b|->\w*_minor\b|\[\s*[\'"]\w*_minor[\'"]\s*\]/', $out)) {
                $found[] = 'raw *_minor value: '.trim($out);
            }
        }

        return $found;
    }

    /** @return array<string, list<string>> path => violations, for every .blade.php file with any */
    public static function scanDirectory(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $v = self::violations((string) file_get_contents($file->getPathname()));
                if ($v !== []) {
                    $out[$file->getPathname()] = $v;
                }
            }
        }
        ksort($out);

        return $out;
    }
}
