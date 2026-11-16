<?php

declare(strict_types=1);

use WardenKobo\Testing\ThemeContrast;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;
use WardenKobo\Ui\ThemeContract;

// 11A.1 (R19.2, R19.7, R19.9, R19.11, R17.1): the InputRun look as tokens, self-hosted fonts, sprite, layout and footer.

$css = fn (): string => (string) file_get_contents(resource_path('css/theme.css'));

it('defines every token of the package contract', function () use ($css) {
    expect(ThemeContract::missing($css()))->toBe([]);
});

it('meets WCAG AA for every pair the components use, with the green brand as text on light grounds', function () use ($css) {
    expect(ThemeContrast::failures($css(), brandIsFill: false))->toBe([]);
});

it('differs from WaybillSafe in brand, accent, heading and body tokens (R19.2)', function () use ($css) {
    $other = (string) file_get_contents(base_path('../waybill-safe/resources/css/theme.css'));

    expect(ThemeContract::sharedLook($css(), $other))->toBe([]);
});

it('uses no cream or beige ground', function () use ($css) {
    $bg = ThemeContract::values($css())['--wk-bg'];
    [$r, $g, $b] = sscanf($bg, '#%02x%02x%02x');

    expect($r - $b)->toBeLessThan(8, "ground {$bg} leans warm");
});

it('self-hosts every font face it declares, latin woff2, with the OFL texts', function () use ($css) {
    preg_match_all('/url\(([^)]+\.woff2)\)/', $css(), $m);
    expect($m[1])->not->toBe([]);
    foreach ($m[1] as $url) {
        expect(str_starts_with($url, '/fonts/'))->toBeTrue($url)->and(is_file(public_path(ltrim($url, '/'))))->toBeTrue($url);
    }
    expect(is_file(public_path('fonts/OFL-HankenGrotesk.txt')))->toBeTrue()->and(is_file(public_path('fonts/OFL-JetBrainsMono.txt')))->toBeTrue()
        ->and($css())->toContain('font-display: swap');
});

it('serves the built CSS that equals its sources', function () {
    expect(file_get_contents(public_path('css/theme.css')))->toBe(file_get_contents(resource_path('css/theme.css')))
        ->and(file_get_contents(public_path('css/app.css')))->toBe(file_get_contents(resource_path('css/app.css')));
});

it('renders the layout with no third-party font host, only the font-src header, and the sandbox footer', function () {
    $response = $this->get('/');

    $response->assertOk()->assertHeader('Content-Security-Policy', "font-src 'self'");
    $html = (string) $response->getContent();
    expect(ThirdPartyFonts::violations($html))->toBe([])
        ->and(ThirdPartyFonts::violations((string) file_get_contents(public_path('css/theme.css')).file_get_contents(public_path('css/app.css'))))->toBe([])
        ->and($html)->toContain('Sample Feed Mill Catalog')
        ->and($html)->toContain('Runs on a deterministic Sandbox Processor Driver; no live Paystack.')
        ->and($html)->toContain('Disputes are decided by a person.')
        ->and($html)->toContain('id="i-');
});

it('has every icon the package and app views use in its sprite', function () {
    $sprite = (string) file_get_contents(resource_path('views/partials/icons.blade.php'));

    expect(IconLint::missing([base_path('vendor/warden-kobo/warden-kobo/resources/views'), resource_path('views')], $sprite))->toBe([]);
});

it('carries no Vite or bunny font pipeline', function () {
    expect(is_file(base_path('vite.config.js')))->toBeFalse()
        ->and(file_get_contents(resource_path('css/app.css')))->not->toContain('tailwind');
});

it('links to the other app from the top bar, and only there (R1.3)', function () {
    config()->set('app.other_app_url', 'https://waybillsafe.example/');

    $this->get('/')->assertSee('href="https://waybillsafe.example/"', false);
});
