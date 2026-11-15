<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\FakeClock;

it('returns the instant it was built with and does not move on its own', function () {
    $clock = new FakeClock(CarbonImmutable::parse('2026-03-01 10:00:00', 'UTC'));

    expect($clock)->toBeInstanceOf(Clock::class)
        ->and($clock->now()->toIso8601String())->toBe('2026-03-01T10:00:00+00:00')
        ->and($clock->now()->equalTo($clock->now()))->toBeTrue();
});

it('can be set to a new instant', function () {
    $clock = new FakeClock(CarbonImmutable::parse('2026-03-01 10:00:00', 'UTC'));
    $clock->set(CarbonImmutable::parse('2027-01-01 00:00:00', 'UTC'));

    expect($clock->now()->toIso8601String())->toBe('2027-01-01T00:00:00+00:00');
});

it('advances by seconds and by hours', function () {
    $clock = new FakeClock(CarbonImmutable::parse('2026-03-01 10:00:00', 'UTC'));

    $clock->advanceSeconds(90);
    expect($clock->now()->toIso8601String())->toBe('2026-03-01T10:01:30+00:00');

    $clock->advanceHours(24);
    expect($clock->now()->toIso8601String())->toBe('2026-03-02T10:01:30+00:00');
});

it('hands out immutable instants: mutating a returned value does not move the clock', function () {
    $clock = new FakeClock(CarbonImmutable::parse('2026-03-01 10:00:00', 'UTC'));

    $taken = $clock->now();
    $taken->addDays(5);
    $clock->advanceSeconds(1);

    expect($taken->toIso8601String())->toBe('2026-03-01T10:00:00+00:00')
        ->and($clock->now()->toIso8601String())->toBe('2026-03-01T10:00:01+00:00');
});
