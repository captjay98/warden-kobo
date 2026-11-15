<?php

declare(strict_types=1);

namespace WardenKobo\Clock;

use Carbon\CarbonImmutable;

final class SystemClock implements Clock
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC'); // the one permitted real-time read; outside Escrow/Warden/Kobo
    }
}
