<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Every icon a view names must exist in that app's sprite (design 18.2). */
final class IconLint
{
    /**
     * @param  list<string>  $dirs
     * @return list<string> icon names used by literal `<x-wk::icon name>` and `<x-wk::status-chip kind>`, in first-use order
     */
    public static function used(array $dirs): array
    {
        $names = [];
        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }
                $text = (string) file_get_contents($file->getPathname());
                if ($file->getFilename() === 'status-chip.blade.php') {
                    array_push($names, ...array_column(StatusChip::KINDS, 'icon'));
                }
                preg_match_all('/<x-wk::(?:icon\s[^>]*?\bname|status-chip\s[^>]*?\bkind)="([a-z0-9-]+)"/', $text, $m, PREG_SET_ORDER);
                foreach ($m as $hit) {
                    $names[] = str_contains($hit[0], 'status-chip') ? (StatusChip::KINDS[$hit[1]]['icon'] ?? $hit[1]) : $hit[1];
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $dirs
     * @return list<string> used icons the sprite has no symbol for
     */
    public static function missing(array $dirs, string $sprite): array
    {
        return array_values(array_filter(self::used($dirs), fn (string $n): bool => ! str_contains($sprite, "id=\"i-{$n}\"")));
    }
}
