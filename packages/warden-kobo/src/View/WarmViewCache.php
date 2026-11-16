<?php

declare(strict_types=1);

namespace WardenKobo\View;

use Illuminate\Filesystem\Filesystem;

/**
 * On Lambda the build output is read-only, but Blade needs a writable compiled-views directory (Livewire renders a full page
 * through Blade::render(string), which writes a view file on the first request; found by the first live deploy, 10.6). The
 * views are compiled at build time into bootstrap/cache/views; at boot this copies each one that is missing into the writable
 * compiled path, so a cold start reuses them instead of recompiling. Files already there are never replaced.
 */
final class WarmViewCache
{
    /** @return int how many files were copied */
    public static function apply(Filesystem $files, string $from, string $to): int
    {
        $from = rtrim($from, '/');
        $to = rtrim($to, '/');
        if ($from === '' || $to === '' || $from === $to || ! $files->isDirectory($from)) {
            return 0;
        }
        $files->ensureDirectoryExists($to);
        $copied = 0;
        foreach ($files->files($from) as $file) {
            $target = $to.'/'.$file->getFilename();
            if (! $files->exists($target)) {
                $files->copy($file->getPathname(), $target);
                $copied++;
            }
        }

        return $copied;
    }
}
