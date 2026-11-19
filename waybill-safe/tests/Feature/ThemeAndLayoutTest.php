<?php

declare(strict_types=1);

use WardenKobo\Testing\ThemeContrast;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;
use WardenKobo\Ui\ThemeContract;

// 10A.1 (R19.2, R19.7, R19.9, R19.11, R17.1): the waybill look as tokens, self-hosted fonts, sprite, layout and footer.

$css = fn (): string => (string) file_get_contents(resource_path('css/theme.css'));

it('defines every token of the package contract', function () use ($css) {
    expect(ThemeContract::missing($css()))->toBe([]);
});

it('meets WCAG AA for every pair the components use, with the yellow brand as a fill under ink', function () use ($css) {
    expect(ThemeContrast::failures($css(), brandIsFill: true))->toBe([]);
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
    expect(is_file(public_path('fonts/OFL-Barlow.txt')))->toBeTrue()->and(is_file(public_path('fonts/OFL-IBMPlexMono.txt')))->toBeTrue()
        ->and($css())->toContain('font-display: swap');
});

it('serves the built CSS that equals its sources', function () {
    expect(file_get_contents(public_path('css/theme.css')))->toBe(file_get_contents(resource_path('css/theme.css')))
        ->and(file_get_contents(public_path('css/app.css')))->toBe(file_get_contents(resource_path('css/app.css')));
});

it('renders the layout with no third-party font host, only the font-src header, and the sandbox footer', function () {
    // A page layout, not the landing page: the landing page has its own honesty section that names Paystack (S23).
    $response = $this->get(route('warden-kobo.member.signin', [], false));

    $response->assertOk()->assertHeader('Content-Security-Policy', "font-src 'self'");
    $html = (string) $response->getContent();
    expect(ThirdPartyFonts::violations($html))->toBe([])
        ->and(ThirdPartyFonts::violations((string) file_get_contents(public_path('css/theme.css')).file_get_contents(public_path('css/app.css'))))->toBe([])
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

// Owner decision (19 Nov 2026, overrides R1.3): the two apps are independent entries. No link to, and no mention of, the other app.
it('links to no other app and names none, in any page or layout view', function () {
    foreach (['/', '/about', route('warden-kobo.member.signin', [], false), route('warden-kobo.judge.signup', [], false)] as $path) {
        $html = (string) $this->get($path)->getContent();

        expect($html)->not->toMatch('/InputRun|input-run|inputrun/i')->and($html)->not->toContain('other_app');
    }

    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));
    foreach ($views as $file) {
        $src = (string) file_get_contents($file->getPathname());
        expect($src)->not->toMatch('/InputRun|input-run|inputrun|other_app/i');
    }

    expect(config('app.other_app_url'))->toBeNull()
        ->and((string) file_get_contents(base_path('lang/en/landing.php')))->not->toMatch('/InputRun/i');
});

it('keeps the honesty notes verbatim on the About this demo page', function () {
    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('Runs on a deterministic Sandbox Processor Driver; no live Paystack.')
        ->and($html)->toContain('Paystack Split and Transfers do not give multi-day escrow on their own; holding customer funds in production needs a CBN-licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.')
        ->and($html)->toContain('Disputes are decided by a person.');
});

// Gate 10A.7 defect: a step's bold words and amount were laid out as separate grid cells. A step is running text, so
// the step rule must not turn the list item itself into a grid.
it('lays a numbered step out as running text, not as a grid of its inline pieces', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));
    preg_match_all('/\.wb-steps li\s*\{([^}]*)\}/', $css, $m);

    expect($m[1])->not->toBe([]);
    foreach ($m[1] as $rule) {
        expect($rule)->not->toMatch('/display:\s*(grid|flex)/');
    }
});

// Review defect 2: the codes note sat flush against the "Get new codes" button. The block lays its children out with a token gap.
it('spaces the codes note from the code buttons with a spacing token', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));
    preg_match_all('/\.wk-code-reveal\s*\{([^}]*)\}/', $css, $m);

    expect($m[1])->not->toBe([])->and(implode(' ', $m[1]))->toMatch('/display:\s*grid/')->and(implode(' ', $m[1]))->toMatch('/gap:\s*var\(--wb-s[2-5]\)/');
});

// UI QA D1/D2/D3, D5: the driver phone no longer overlaps the buyer phone, no literal colour sits in app.css, and the return-fee link takes a token colour.
it('keeps the landing phones apart, with no literal colour and a token-coloured return-fee link', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->not->toMatch('/\.wb-phone--driver\s*\{[^}]*margin-left:\s*-/')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0)
        ->and($css)->toMatch('/\.wb-return-fee a\s*\{[^}]*color:\s*var\(--wk-ink\)/');
});
