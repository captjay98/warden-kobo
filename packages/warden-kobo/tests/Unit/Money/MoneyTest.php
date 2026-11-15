<?php

declare(strict_types=1);

use WardenKobo\Money\Money;
use WardenKobo\Money\MoneyOverflowException;

it('builds from kobo and naira', function () {
    expect(Money::kobo(2250)->minor())->toBe(2250)
        ->and(Money::naira(1500)->minor())->toBe(150000)
        ->and(Money::zero()->minor())->toBe(0);
});

it('refuses float input', function () {
    expect(fn () => Money::kobo(1.5))->toThrow(TypeError::class)
        ->and(fn () => Money::naira(1.5))->toThrow(TypeError::class)
        ->and(fn () => Money::kobo('100'))->toThrow(TypeError::class);
});

it('adds, subtracts and multiplies with integers', function () {
    $a = Money::kobo(15_000_000);
    $b = Money::kobo(500_000);

    expect($a->add($b)->minor())->toBe(15_500_000)
        ->and($a->sub($b)->minor())->toBe(14_500_000)
        ->and($b->mul(3)->minor())->toBe(1_500_000)
        ->and($b->sub($a)->minor())->toBe(-14_500_000);
});

it('throws MoneyOverflowException on overflow instead of going float', function () {
    $max = Money::kobo(PHP_INT_MAX);
    $min = Money::kobo(PHP_INT_MIN);

    expect(fn () => $max->add(Money::kobo(1)))->toThrow(MoneyOverflowException::class)
        ->and(fn () => $min->sub(Money::kobo(1)))->toThrow(MoneyOverflowException::class)
        ->and(fn () => $min->add(Money::kobo(-1)))->toThrow(MoneyOverflowException::class)
        ->and(fn () => $max->mul(2))->toThrow(MoneyOverflowException::class)
        ->and(fn () => $min->mul(-1))->toThrow(MoneyOverflowException::class)
        ->and(fn () => Money::naira(PHP_INT_MAX))->toThrow(MoneyOverflowException::class)
        ->and($max->add(Money::kobo(0))->minor())->toBe(PHP_INT_MAX)
        ->and($max->mul(1)->minor())->toBe(PHP_INT_MAX);
});

it('refuses a float multiplier', function () {
    expect(fn () => Money::kobo(100)->mul(1.5))->toThrow(TypeError::class);
});

it('compares by value', function () {
    expect(Money::kobo(5)->equals(Money::kobo(5)))->toBeTrue()
        ->and(Money::kobo(5)->equals(Money::kobo(6)))->toBeFalse()
        ->and(Money::kobo(5)->isZero())->toBeFalse()
        ->and(Money::zero()->isZero())->toBeTrue()
        ->and(Money::kobo(-1)->isNegative())->toBeTrue()
        ->and(Money::kobo(5)->greaterThan(Money::kobo(4)))->toBeTrue()
        ->and(Money::kobo(5)->lessThan(Money::kobo(4)))->toBeFalse();
});
