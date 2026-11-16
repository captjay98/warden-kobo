<?php

declare(strict_types=1);

use WardenKobo\Ui\ThemeContract;

function wkFullTheme(array $override = []): string
{
    $css = ':root{';
    foreach (ThemeContract::TOKENS as $t) {
        $css .= $t . ':' . ($override[$t] ?? 'v-' . $t) . ';';
    }

    return $css . '}';
}

it('lists the 20 required tokens of design 18.1', function () {
    expect(ThemeContract::TOKENS)->toHaveCount(20)->and(ThemeContract::TOKENS)->toContain('--wk-focus-ring');
});

it('accepts a theme that defines every token', function () {
    expect(ThemeContract::missing(wkFullTheme()))->toBe([]);
});

it('names the tokens a theme leaves out or leaves empty', function () {
    $css = str_replace('--wk-radius:v---wk-radius;', '--wk-ok:;', wkFullTheme());
    expect(ThemeContract::missing($css))->toContain('--wk-radius')->toContain('--wk-ok');
});

it('ignores tokens that only appear inside comments', function () {
    expect(ThemeContract::missing('/* --wk-bg:1; */'))->toContain('--wk-bg');
});

it('passes two apps with distinct brand, accent and heading/body fonts', function () {
    $b = wkFullTheme(['--wk-brand' => 'other', '--wk-brand-soft' => 'o2', '--wk-accent' => 'o3',
        '--wk-accent-soft' => 'o4', '--wk-font-display' => 'o5', '--wk-font-body' => 'o6']);
    expect(ThemeContract::sharedLook(wkFullTheme(), $b))->toBe([]);
});

it('flags shared brand and body font, but exempts neutral, status and mono', function () {
    $a = wkFullTheme();
    $b = wkFullTheme(['--wk-brand-soft' => 'o2', '--wk-accent' => 'o3', '--wk-accent-soft' => 'o4',
        '--wk-font-display' => 'o5']);
    expect(ThemeContract::sharedLook($a, $b))->toBe(['--wk-brand', '--wk-font-body']);
});

it('checks both real apps theme.css when they exist', function () {
    $root = dirname(__DIR__, 5);
    $css = [];
    foreach (['waybill-safe', 'input-run'] as $app) {
        $f = $root . '/' . $app . '/resources/css/theme.css';
        if (! is_file($f)) {
            $this->markTestSkipped('theme.css arrives with 10A.1 and 11A.1');
        }
        $css[] = (string) file_get_contents($f);
        expect(ThemeContract::missing($css[count($css) - 1]))->toBe([]);
    }
    expect(ThemeContract::sharedLook($css[0], $css[1]))->toBe([]);
});

// Dark theme (InputRun 18A.1 fix): dark overrides live in the same theme.css, and must not change what the light helpers read.
function wkWithDark(): string
{
    return wkFullTheme(['--wk-bg' => '#ffffff'])
        .':root[data-theme="dark"]{--wk-bg:#121413;--ir-extra:#000000;}'
        .'@media (prefers-color-scheme: dark){:root:not([data-theme]){--wk-bg:#121413;--ir-extra:#000000;}}';
}

it('reads the light values only, whatever dark blocks follow', function () {
    expect(ThemeContract::values(wkWithDark())['--wk-bg'])->toBe('#ffffff')
        ->and(ThemeContract::missing(wkWithDark()))->toBe([]);
});

it('reads the dark overrides from the explicit dark block', function () {
    expect(ThemeContract::darkValues(wkWithDark()))->toBe(['--wk-bg' => '#121413', '--ir-extra' => '#000000'])
        ->and(ThemeContract::darkValues(wkFullTheme()))->toBe([]);
});

it('reads the system-default dark block separately', function () {
    expect(ThemeContract::systemDarkValues(wkWithDark()))->toBe(['--wk-bg' => '#121413', '--ir-extra' => '#000000'])
        ->and(ThemeContract::systemDarkValues(wkFullTheme()))->toBe([]);
});
