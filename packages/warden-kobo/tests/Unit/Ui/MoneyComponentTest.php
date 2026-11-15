<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use WardenKobo\Tests\TestCase;
use WardenKobo\Ui\CurrencyDisplay;

uses(TestCase::class);

it('keeps the usd toggle in the session, off by default', function () {
    $display = new CurrencyDisplay();

    expect($display->showsUsd())->toBeFalse();

    $display->set(true);
    expect($display->showsUsd())->toBeTrue()
        ->and(session()->get(CurrencyDisplay::SESSION_KEY))->toBeTrue();

    expect($display->toggle())->toBeFalse()
        ->and($display->showsUsd())->toBeFalse();
});

it('renders naira only while the toggle is off', function () {
    $html = Blade::render('<x-wk::money :kobo="14775000" />');

    expect($html)->toContain('₦147,750')
        ->and($html)->not->toContain('$105.54')
        ->and($html)->not->toContain('Fixed display rate');
});

it('renders naira as the main figure with the usd line and label when the toggle is on', function () {
    (new CurrencyDisplay())->set(true);

    $html = Blade::render('<x-wk::money :kobo="14775000" />');

    expect($html)->toContain('₦147,750')
        ->and($html)->toContain('$105.54')
        ->and($html)->toContain('Fixed display rate: ₦1,400 = $1')
        ->and(strpos($html, '₦147,750'))->toBeLessThan(strpos($html, '$105.54'));
});

it('always shows the usd line when console is forced on', function () {
    $html = Blade::render('<x-wk::money :kobo="14775000" :console="true" />');

    expect($html)->toContain('₦147,750')
        ->and($html)->toContain('$105.54')
        ->and($html)->toContain('Fixed display rate: ₦1,400 = $1');
});

it('keeps look values out of the package views', function () {
    $files = glob(dirname(__DIR__, 3) . '/resources/views/components/*.blade.php') ?: [];

    expect($files)->not->toBe([]);

    foreach ($files as $file) {
        $source = (string) file_get_contents($file);
        expect(preg_match('/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(|font-family|@font-face|\d\s*px\b|style\s*=/i', $source))
            ->toBe(0, basename($file));
    }
});
