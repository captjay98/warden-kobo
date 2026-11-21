<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Members;
use WardenKobo\Workspace\CurrentWorkspace;

// Site header v3 (docs/ui/screens.md H1 to H4, owner review 21 Nov 2026): logo left, nav centred, actions right with the theme toggle at
// the far right; below 900px a page with a nav shows the primary action, a Menu button and the toggle. Behaviour: the package's
// site-menu.js. Look and keyboard: e2e/specs/header-input-run.spec.ts.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

$header = function (string $html): string {
    preg_match('/<header\b.*?<\/header>/s', $html, $m);
    expect($m)->not->toBe([]);

    return $m[0];
};

it('puts the logo first, the anchors in the centre and Sign in, Sign up and the theme toggle on the right of the landing header', function () use ($header) {
    $html = (string) $this->get('/')->assertOk()->getContent();
    $h = $header($html);
    preg_match('/<nav class="ir-hd__nav"[^>]*>(.*?)<\/nav>/s', $h, $n);
    preg_match_all('/href="(#[a-z]+)"/', $n[1] ?? '', $anchors);
    preg_match('/<div class="ir-hd__actions">(.*?)<\/div>\s*<\/div>/s', $h, $a);

    expect(strpos($h, 'ir-bar__brand'))->toBeLessThan(strpos($h, 'class="ir-hd__nav"'))
        ->and(strpos($h, 'class="ir-hd__nav"'))->toBeLessThan(strpos($h, 'class="ir-hd__actions"'))
        ->and($n[0])->toContain('aria-label="Main"')->and($anchors[1])->toBe(['#agent', '#flow', '#screens', '#checks', '#heist'])
        ->and($h)->toMatch('/<a class="ir-hd__signin" href="[^"]*sign-in">\s*Sign in\s*<\/a>/')
        ->and($h)->toMatch('/<a class="ir-hd__signup" data-warm href="[^"]*sign-up">\s*Sign up\s*<\/a>/')
        ->and(strrpos($h, 'data-ir-theme-toggle'))->toBeGreaterThan(strpos($h, 'data-wk-menu-button'))
        ->and(strpos($h, 'data-wk-menu-button'))->toBeGreaterThan(strpos($h, 'ir-hd__signup'));
});

it('gives the landing a Menu button that names its state and a hidden panel with the nav and Sign in', function () use ($header) {
    $html = (string) $this->get('/')->assertOk()->getContent();
    $h = $header($html);

    expect($h)->toMatch('/<button type="button" class="ir-hd__menu" data-wk-menu-button aria-expanded="false" aria-controls="wk-site-menu" aria-label="Menu">/')
        ->and($h)->toMatch('/<div class="ir-hd__panel" id="wk-site-menu"[^>]*\bhidden\b/')
        ->and($h)->toContain('data-wk-menu-close')->and($h)->toContain('aria-label="Close menu"')
        ->and(substr_count($h, 'href="#heist"'))->toBe(2)
        ->and(substr_count($h, 'href="'.route('warden-kobo.member.signin').'"'))->toBe(2)
        ->and($html)->toContain('<script src="/js/site-menu.js" defer></script>');
});

it('keeps logo left and Sign in, Sign up and the toggle right on a page with no nav, with no Menu button', function (string $route) use ($header) {
    $h = $header((string) $this->get(route($route, [], false))->assertOk()->getContent());

    expect(strpos($h, 'ir-bar__brand'))->toBeLessThan(strpos($h, 'ir-hd__actions'))
        ->and($h)->toContain('ir-hd__row')->and($h)->toContain('wk-auth-links')->and($h)->toContain('data-ir-theme-toggle')
        ->and($h)->not->toContain('ir-hd__nav')->and($h)->not->toContain('data-wk-menu-button')
        ->and(strpos($h, 'wk-auth-links'))->toBeGreaterThan(strpos($h, 'ir-hd__actions'))
        ->and(strpos($h, 'data-ir-theme-toggle'))->toBeGreaterThan(strpos($h, 'wk-auth-links'));
})->with(['warden-kobo.member.signup', 'warden-kobo.member.signin', 'warden-kobo.judge.signup']);

it('centres a member\'s nav in the header and puts the same links in the menu panel', function () use ($header) {
    $html = (string) $this->actingAs(Members::make('Amina'))->get('/orders')->assertOk()->getContent();
    $h = $header($html);

    expect(strpos($h, 'ir-bar__brand'))->toBeLessThan(strpos($h, 'ir-hd__nav'))
        ->and(strpos($h, 'ir-hd__nav'))->toBeLessThan(strpos($h, 'ir-hd__actions'))
        ->and($h)->toContain('aria-label="'.__('accounts.nav.label').'"')->and($h)->toContain('data-wk-menu-button')
        ->and(substr_count($h, 'href="/orders"'))->toBe(2)->and(substr_count($h, 'href="/inbox"'))->toBe(2)
        ->and($html)->toContain('<script src="/js/site-menu.js" defer></script>');
});

it('serves the package\'s site-menu.js unchanged and copies it in composer css', function () {
    expect(public_path('js/site-menu.js'))->toBeFile()
        ->and(file_get_contents(public_path('js/site-menu.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/site-menu.js')))
        ->and((string) file_get_contents(base_path('composer.json')))->toContain('site-menu.js');
});

it('lays the header out on one three-column row from 900px and hides the nav behind Menu below it, tokens only', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch('/\.ir-hd__row \{[^}]*display: grid;[^}]*grid-template-columns: minmax\(0, 1fr\) auto minmax\(0, 1fr\)/')
        ->and($css)->toMatch('/@media \(max-width: 899px\) \{[^@]*\.ir-hd__nav \{ display: none; \}/')
        ->and($css)->toMatch('/@media \(min-width: 900px\) \{[^@]*\.ir-hd__menu, \.ir-hd__panel \{ display: none !important; \}/');
    preg_match_all('/\.ir-hd[^{]*\{([^}]*)\}/', $css, $rules);
    expect(implode("\n", $rules[1]))->not->toMatch('/#[0-9a-f]{3,8}\b|rgb\(/i');
});
