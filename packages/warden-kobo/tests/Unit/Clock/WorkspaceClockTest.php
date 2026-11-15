<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Clock\WorkspaceClock;

function wkBase(): FakeClock
{
    return new FakeClock(CarbonImmutable::parse('2026-03-01 10:00:00', 'UTC'));
}

it('implements Clock and returns the base time for a zero offset', function () {
    $clock = new WorkspaceClock(wkBase(), 0);

    expect($clock)->toBeInstanceOf(Clock::class)
        ->and($clock->now()->toIso8601String())->toBe('2026-03-01T10:00:00+00:00');
});

it('adds the offset in seconds, including multi-day offsets', function (int $offset, string $expected) {
    expect((new WorkspaceClock(wkBase(), $offset))->now()->toIso8601String())->toBe($expected);
})->with([
    '1 second' => [1, '2026-03-01T10:00:01+00:00'],
    '24 hours' => [86_400, '2026-03-02T10:00:00+00:00'],
    '48 hours' => [172_800, '2026-03-03T10:00:00+00:00'],
    '72 hours' => [259_200, '2026-03-04T10:00:00+00:00'],
    '24+48+72 hours' => [(24 + 48 + 72) * 3600, '2026-03-07T10:00:00+00:00'],
    'negative' => [-3_600, '2026-03-01T09:00:00+00:00'],
]);

it('follows the base clock as it moves', function () {
    $base = wkBase();
    $clock = new WorkspaceClock($base, 86_400);

    $base->advanceHours(1);

    expect($clock->now()->toIso8601String())->toBe('2026-03-02T11:00:00+00:00');
});

it('is immutable: does not alter the base clock and returns a CarbonImmutable', function () {
    $base = wkBase();
    $clock = new WorkspaceClock($base, 259_200);

    $result = $clock->now();
    $result->addYear();

    expect($result)->toBeInstanceOf(CarbonImmutable::class)
        ->and($base->now()->toIso8601String())->toBe('2026-03-01T10:00:00+00:00')
        ->and($clock->now()->toIso8601String())->toBe('2026-03-04T10:00:00+00:00');
});

it('two workspaces over one base clock do not affect each other', function () {
    $base = wkBase();
    $a = new WorkspaceClock($base, 0);
    $b = new WorkspaceClock($base, 172_800);

    expect($a->now()->toIso8601String())->toBe('2026-03-01T10:00:00+00:00')
        ->and($b->now()->toIso8601String())->toBe('2026-03-03T10:00:00+00:00');
});
