<?php

declare(strict_types=1);

use WardenKobo\Money\Fx;
use WardenKobo\Money\NairaFormatter;

it('carries the fixed-rate label', function () {
    expect(Fx::LABEL)->toBe('Fixed display rate: ₦1,400 = $1')
        ->and(Fx::LABEL)->toBe(NairaFormatter::USD_LABEL);
});

it('converts kobo to cents half-up with intdiv($kobo + 700, 1400)', function (int $kobo, int $cents) {
    expect(Fx::usdCents($kobo))->toBe($cents);
})->with([
    'zero' => [0, 0],
    'just under half a cent' => [699, 0],
    'half a cent' => [700, 1],
    'one cent' => [1_400, 1],
    'reference release' => [14_775_000, 10_554],
]);

it('prints the usd line with dollar separators and two-digit cents', function (int $kobo, string $line) {
    expect(Fx::usdLine($kobo))->toBe($line);
})->with([
    'reference release' => [14_775_000, '$105.54'],
    'zero' => [0, '$0.00'],
    'single cent' => [1_400, '$0.01'],
    'under a dollar' => [140_000, '$1.00'],
    'thousands' => [15_500_000_00, '$11,071.43'],
]);

it('refuses a negative amount', function () {
    expect(fn () => Fx::usdCents(-1))->toThrow(InvalidArgumentException::class);
});
