<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** A window in plain words through the app's `outcomes.duration.*` lines: whole days when the hours divide by 24, hours otherwise. */
final class WindowWords
{
    public static function duration(int $hours, ?string $namespace = null): string
    {
        $prefix = $namespace === null ? '' : $namespace.'::';
        if ($hours >= 24 && $hours % 24 === 0) {
            $days = intdiv($hours, 24);

            return trans_choice("{$prefix}outcomes.duration.days", $days, ['count' => $days]);
        }

        return trans_choice("{$prefix}outcomes.duration.hours", $hours, ['count' => $hours]);
    }
}
