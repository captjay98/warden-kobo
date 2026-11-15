<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use Carbon\CarbonInterface;

/** "47h 30m", or "due now" once the time has come. Whole minutes, integer arithmetic. */
final class TimeLeft
{
    public static function format(CarbonInterface $now, CarbonInterface $until): string
    {
        $seconds = $until->getTimestamp() - $now->getTimestamp();
        if ($seconds <= 0) {
            return 'due now';
        }
        $minutes = intdiv($seconds, 60);

        return intdiv($minutes, 60).'h '.($minutes % 60).'m';
    }
}
