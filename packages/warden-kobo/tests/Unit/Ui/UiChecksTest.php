<?php

declare(strict_types=1);

use WardenKobo\Testing\ThemeContrast;
use WardenKobo\Testing\ThirdPartyFonts;

// 9A.11 (R19.9, R19.11, design 18.2, 18.8): reusable checks for the apps, proven with a passing and a failing fixture.

$themes = dirname(__DIR__, 2).'/Fixtures/themes';

it('computes the WCAG contrast ratio', function () {
    expect(ThemeContrast::ratio('#000000', '#ffffff'))->toBe(21.0)
        ->and(round(ThemeContrast::ratio('#777777', '#ffffff'), 2))->toBe(4.48);
});

it('passes a theme whose token pairs meet AA, with the yellow brand checked as a fill under ink', function () use ($themes) {
    expect(ThemeContrast::failures((string) file_get_contents($themes.'/good.css'), brandIsFill: true))->toBe([]);
});

it('names each failing pair of a bad theme', function () use ($themes) {
    $failures = ThemeContrast::failures((string) file_get_contents($themes.'/bad.css'), brandIsFill: true);

    expect(implode("\n", $failures))->toContain('--wk-muted on --wk-surface')->toContain('--wk-danger on --wk-danger-soft');
});

it('refuses to guess a token it cannot resolve to a colour', function () {
    expect(ThemeContrast::failures(':root{--wk-ink: var(--x);}', brandIsFill: false))->not->toBe([]);
});

it('yellow brand text on a light ground fails unless it is only used as a fill', function () use ($themes) {
    $css = (string) file_get_contents($themes.'/good.css');

    expect(implode("\n", ThemeContrast::failures($css, brandIsFill: false)))->toContain('--wk-brand');
});

it('finds third-party font hosts in HTML and CSS', function (string $text) {
    expect(ThirdPartyFonts::violations($text))->not->toBe([]);
})->with([
    'google css' => ['<link href="https://fonts.googleapis.com/css2?family=Barlow" rel="stylesheet">'],
    'gstatic' => ['@font-face{src:url(https://fonts.gstatic.com/s/barlow.woff2)}'],
    'import' => ['@import url("https://cdn.example.com/font.css");'],
    'typekit' => ['<script src="https://use.typekit.net/abc.js"></script>'],
]);

it('accepts self-hosted fonts', function () {
    expect(ThirdPartyFonts::violations('@font-face{font-family:"Barlow";src:url(/fonts/barlow-400.woff2) format("woff2")}<link rel="stylesheet" href="/build/app.css">'))->toBe([]);
});

it('ships the Playwright axe and keyboard helper', function () {
    $file = dirname(__DIR__, 2).'/e2e/helpers/axe-and-keyboard.mjs';

    expect(is_file($file))->toBeTrue()
        ->and(shell_exec('node --check '.escapeshellarg($file).' 2>&1'))->toBe(null);
});
