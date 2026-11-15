<?php

declare(strict_types=1);

use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

it('formats whole naira with the naira sign and thousands separators', function () {
    expect(NairaFormatter::format(Money::kobo(15_500_000)))->toBe('₦155,000')
        ->and(NairaFormatter::format(Money::kobo(14_775_000)))->toBe('₦147,750')
        ->and(NairaFormatter::format(Money::kobo(500_000)))->toBe('₦5,000')
        ->and(NairaFormatter::format(Money::kobo(225_000)))->toBe('₦2,250')
        ->and(NairaFormatter::format(Money::kobo(100)))->toBe('₦1')
        ->and(NairaFormatter::format(Money::zero()))->toBe('₦0')
        ->and(NairaFormatter::format(Money::kobo(123_456_700)))->toBe('₦1,234,567');
});

it('shows exactly two decimals when kobo is not a whole naira, never rounding', function () {
    expect(NairaFormatter::format(Money::kobo(225_002)))->toBe('₦2,250.02')
        ->and(NairaFormatter::format(Money::kobo(5)))->toBe('₦0.05')
        ->and(NairaFormatter::format(Money::kobo(99)))->toBe('₦0.99')
        ->and(NairaFormatter::format(Money::kobo(150)))->toBe('₦1.50');
});

it('formats negatives with a leading minus', function () {
    expect(NairaFormatter::format(Money::kobo(-14_775_000)))->toBe('-₦147,750')
        ->and(NairaFormatter::format(Money::kobo(-5)))->toBe('-₦0.05');
});

it('formats the extremes of the integer range without going float', function () {
    expect(NairaFormatter::format(Money::kobo(PHP_INT_MAX)))->toBe('₦92,233,720,368,547,758.07')
        ->and(NairaFormatter::format(Money::kobo(PHP_INT_MIN)))->toBe('-₦92,233,720,368,547,758.08');
});

it('shows the fixed-rate USD display, N1,400 = $1, half-up in cents', function () {
    expect(NairaFormatter::usd(Money::kobo(14_775_000)))->toBe('$105.54')
        ->and(NairaFormatter::usd(Money::naira(1_400)))->toBe('$1.00')
        ->and(NairaFormatter::usd(Money::zero()))->toBe('$0.00')
        ->and(NairaFormatter::usd(Money::kobo(700)))->toBe('$0.01')
        ->and(NairaFormatter::usd(Money::kobo(699)))->toBe('$0.00')
        ->and(NairaFormatter::usd(Money::kobo(-14_775_000)))->toBe('-$105.54');
});

it('does not overflow computing USD at the top of the range', function () {
    expect(NairaFormatter::usd(Money::kobo(PHP_INT_MAX)))->toBeString()
        ->and(NairaFormatter::usd(Money::kobo(PHP_INT_MAX)))->toStartWith('$');
});

it('declares the fixed rate label', function () {
    expect(NairaFormatter::USD_LABEL)->toBe('Fixed display rate: ₦1,400 = $1');
});
