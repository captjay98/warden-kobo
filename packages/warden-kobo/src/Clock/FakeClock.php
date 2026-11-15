<?php

declare(strict_types=1);

namespace WardenKobo\Clock;

use Carbon\CarbonImmutable;

/** Test clock: stands still until set or advanced. */
final class FakeClock implements Clock
{
    public function __construct(private CarbonImmutable $current)
    {
    }

    public function now(): CarbonImmutable
    {
        return $this->current;
    }

    public function set(CarbonImmutable $instant): void
    {
        $this->current = $instant;
    }

    public function advanceSeconds(int $seconds): void
    {
        $this->current = $this->current->addSeconds($seconds);
    }

    public function advanceHours(int $hours): void
    {
        $this->current = $this->current->addHours($hours);
    }
}
