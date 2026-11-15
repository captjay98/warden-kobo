<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\SystemClock;

it('implements Clock and returns the current time as CarbonImmutable', function () {
    $clock = new SystemClock();
    $before = time();
    $now = $clock->now();
    $after = time();

    expect($clock)->toBeInstanceOf(Clock::class)
        ->and($now)->toBeInstanceOf(CarbonImmutable::class)
        ->and($now->getTimestamp())->toBeGreaterThanOrEqual($before)
        ->and($now->getTimestamp())->toBeLessThanOrEqual($after);
});

it('returns UTC', function () {
    expect((new SystemClock())->now()->getTimezone()->getName())->toBe('UTC');
});
