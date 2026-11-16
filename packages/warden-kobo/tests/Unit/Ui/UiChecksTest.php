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

it('checks the dark token set for WCAG AA when asked, and reports a failing dark pair', function () {
    $light = ':root{--wk-ink:#111111;--wk-bg:#ffffff;--wk-surface:#ffffff;--wk-muted:#444444;--wk-ok:#14573a;--wk-ok-soft:#e6f1ea;--wk-warn:#3d4a43;--wk-warn-soft:#e9eeeb;--wk-danger:#b3261e;--wk-danger-soft:#fbeceb;--wk-accent:#0d3d28;--wk-accent-soft:#e9eeeb;--wk-brand:#14573a;--wk-brand-soft:#e6f1ea;}';
    $dark = ':root[data-theme="dark"]{--wk-ink:#ececec;--wk-bg:#121413;--wk-surface:#1a1c1b;--wk-muted:#b3b3b3;--wk-ok:#7fd0a8;--wk-ok-soft:#17281f;--wk-warn:#b3b3b3;--wk-warn-soft:#232625;--wk-danger:#f4a29b;--wk-danger-soft:#2e1c1b;--wk-accent:#97dcb8;--wk-accent-soft:#232625;--wk-brand:#7fd0a8;--wk-brand-soft:#17281f;}';

    expect(\WardenKobo\Testing\ThemeContrast::failures($light.$dark, brandIsFill: false, dark: true))->toBe([]);

    $bad = str_replace('--wk-muted:#b3b3b3', '--wk-muted:#222222', $dark);
    expect(\WardenKobo\Testing\ThemeContrast::failures($light.$bad, brandIsFill: false, dark: true))->not->toBe([])
        ->and(\WardenKobo\Testing\ThemeContrast::failures($light.$bad, brandIsFill: false))->toBe([]);
});
