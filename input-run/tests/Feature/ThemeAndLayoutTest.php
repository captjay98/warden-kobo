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
        ->and($html)->toContain('About this demo')->and($html)->not->toContain('Paystack')->and(substr_count($html, 'wk-sandbox-footer'))->toBe(1)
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

// Dark theme (18A.1 fix; docs/ui/screens.md "Dark mode", the :root[data-theme="dark"] block of the InputRun mock).

it('gives every colour token a dark value, and keeps the system default identical to the manual dark block', function () use ($css) {
    $light = ThemeContract::values($css());
    $dark = ThemeContract::darkValues($css());
    // Not colours, so the dark theme leaves them alone: type, shape, size, space.
    $same = fn (string $t): bool => (bool) preg_match('/^--(wk-(font-|radius)|ir-(t-|s\d|tap|radius))/', $t);
    $colours = array_values(array_filter(array_keys($light), fn (string $t): bool => ! $same($t)));

    expect($colours)->not->toBe([])->and(array_values(array_diff($colours, array_keys($dark))))->toBe([]);
    expect(array_values(array_diff(array_keys($dark), array_keys($light))))->toBe([], 'dark overrides a token the light theme never defines');
    expect(ThemeContract::systemDarkValues($css()))->toBe($dark);
});

it('uses the dark tokens of the mock, with the elevation steps and neutral greys', function () use ($css) {
    $dark = ThemeContract::darkValues($css());

    expect($dark['--wk-bg'])->toBe('#121413')->and($dark['--wk-surface'])->toBe('#1a1c1b')
        ->and($dark['--ir-raised'])->toBe('#232625')->and($dark['--ir-overlay'])->toBe('#2b2f2d')->and($dark['--ir-backdrop'])->toBe('#0a0b0b')
        ->and($dark['--wk-brand'])->toBe('#7fd0a8')->and($dark['--wk-danger'])->toBe('#f4a29b')
        ->and($dark['--ir-on-brand'])->toBe('#06130c')->and($dark['--wk-ok-soft'])->toBe('#17281f')->and($dark['--wk-danger-soft'])->toBe('#2e1c1b');
    foreach (['--wk-bg', '--wk-surface', '--ir-raised', '--ir-overlay'] as $t) {
        [$r, $g, $b] = sscanf($dark[$t], '#%02x%02x%02x');
        expect(max($r, $g, $b) - min($r, $g, $b))->toBeLessThan(8, "{$t} is not a near-true grey");
    }
});

it('meets WCAG AA for every pair the components use in the dark theme too', function () use ($css) {
    expect(ThemeContrast::failures($css(), brandIsFill: false, dark: true))->toBe([]);
});

it('declares both colour schemes and uses no literal colour outside the theme file', function () use ($css) {
    expect($css())->toContain('color-scheme: light')->toContain('color-scheme: dark');
    $app = (string) file_get_contents(resource_path('css/app.css'));
    expect(preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(/', $app))->toBe(0);
});

it('puts the theme script and a remembered System / Light / Dark toggle on the app, account and judge layouts', function (string $path, bool $judge) {
    $html = (string) $this->get($path)->assertOk()->getContent();

    expect($html)->toContain('<script src="/js/ir-theme.js"></script>')
        ->and($html)->toContain('data-ir-theme-toggle')->toContain('Theme: System')
        ->and(strpos($html, '/js/ir-theme.js'))->toBeLessThan(strpos($html, '</head>'));
})->with([
    'landing (app layout)' => ['/', false],
    'sign-in (account layout)' => ['/sign-in', false],
    'sign-up (account layout)' => ['/sign-up', false],
    'judge access (judge layout)' => ['/judge/login', false],
]);

it('serves a self-hosted theme script that stores the choice, with no third-party host', function () {
    $js = (string) file_get_contents(public_path('js/ir-theme.js'));

    expect($js)->toContain("'ir-theme'")->toContain('localStorage')->toContain('data-theme')->toContain('data-ir-theme-toggle')
        ->and($js)->not->toMatch('~https?://~');
});

it('keeps the honesty notes verbatim on the About this demo page', function () {
    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('Runs on a deterministic Sandbox Processor Driver; no live Paystack.')
        ->and($html)->toContain('Paystack Split and Transfers do not give multi-day escrow on their own; holding customer funds in production needs a CBN-licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.')
        ->and($html)->toContain('Disputes are decided by a person.');
});
