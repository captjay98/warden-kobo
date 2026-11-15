<?php

declare(strict_types=1);

namespace WardenKobo\Clock;

use Carbon\CarbonImmutable;

/** Real (base) time plus a workspace's clock_offset_seconds (Time Machine). Pure: no state of its own. */
final class WorkspaceClock implements Clock
{
    public function __construct(
        private readonly Clock $base,
        private readonly int $offsetSeconds,
    ) {
    }

    public function now(): CarbonImmutable
    {
        return $this->base->now()->addSeconds($this->offsetSeconds);
    }
}
