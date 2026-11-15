<?php

declare(strict_types=1);

use WardenKobo\Money\NairaFormatter;

it('forRole shows whole naira without decimals', function () {
    expect(NairaFormatter::forRole(15_500_000))->toBe('₦155,000')
        ->and(NairaFormatter::forRole(14_775_000))->toBe('₦147,750')
        ->and(NairaFormatter::forRole(0))->toBe('₦0');
});

it('forRole shows exactly two decimals otherwise, never rounded', function () {
    expect(NairaFormatter::forRole(225_002))->toBe('₦2,250.02')
        ->and(NairaFormatter::forRole(1))->toBe('₦0.01')
        ->and(NairaFormatter::forRole(150))->toBe('₦1.50');
});

it('forLedger prints kobo with separators', function () {
    expect(NairaFormatter::forLedger(15_500_000))->toBe('15,500,000 kobo')
        ->and(NairaFormatter::forLedger(1))->toBe('1 kobo')
        ->and(NairaFormatter::forLedger(0))->toBe('0 kobo');
});
