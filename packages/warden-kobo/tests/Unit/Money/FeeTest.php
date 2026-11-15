<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use WardenKobo\Money\Fee;
use WardenKobo\Money\Money;

uses(TestTrait::class);

it('computes 150 bps of N150,000 as N2,250', function () {
    expect(Fee::bps(Money::kobo(15_000_000), 150)->minor())->toBe(225_000);
});

it('returns zero at 0 bps', function () {
    expect(Fee::bps(Money::kobo(15_000_000), 0)->minor())->toBe(0);
});

it('rounds half up in integer arithmetic', function () {
    // 1 kobo at 5000 bps = 0.5 -> 1; 1 kobo at 4999 bps = 0.4999 -> 0
    expect(Fee::bps(Money::kobo(1), 5000)->minor())->toBe(1)
        ->and(Fee::bps(Money::kobo(1), 4999)->minor())->toBe(0)
        ->and(Fee::bps(Money::kobo(3), 5000)->minor())->toBe(2);
});

it('rejects bps outside 0..10000 and negative items', function () {
    expect(fn () => Fee::bps(Money::kobo(100), -1))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Fee::bps(Money::kobo(100), 10_001))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Fee::bps(Money::kobo(-1), 150))->toThrow(InvalidArgumentException::class);
});

it('does not overflow for the largest item', function () {
    expect(Fee::bps(Money::kobo(PHP_INT_MAX), 10_000)->minor())->toBe(PHP_INT_MAX);
});

// P7 (R4.8): fee + seller_share = item and 0 <= fee <= item.
it('P7: fee plus seller share equals item and fee is within 0..item', function () {
    $this->limitTo(200)->forAll(
        Generators::choose(0, 10_000_000_000),
        Generators::choose(0, 10_000),
    )->then(function (int $item, int $bps): void {
        $fee = Fee::bps(Money::kobo($item), $bps);
        $seller = Money::kobo($item)->sub($fee);

        expect($fee->add($seller)->minor())->toBe($item)
            ->and($fee->minor())->toBeGreaterThanOrEqual(0)
            ->and($fee->minor())->toBeLessThanOrEqual($item);
    });
});
