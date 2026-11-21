<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Members;
use WardenKobo\Workspace\CurrentWorkspace;

// Site header v3 (docs/ui/screens.md H1 to H4, owner review 21 Nov 2026): logo left, nav centred, actions right; below 900px a page with
// a nav shows the primary action and a Menu button that opens a full-screen panel (behaviour in the package's site-menu.js). The look
// and the keyboard behaviour are checked in a browser by e2e/specs/header-waybill-safe.spec.ts.

uses(DatabaseMigrations::class);

beforeEach(fn () => \Livewire\Livewire::flushState());
afterEach(function () {
    CurrentWorkspace::clear();
    \Livewire\Livewire::flushState();
});

$header = function (string $html): string {
    preg_match('/<header\b.*?<\/header>/s', $html, $m);
    expect($m)->not->toBe([]);

    return $m[0];
};
$panel = function (string $html): string {
    preg_match('/<div class="wb-hd__panel"[^>]*>.*?<\/nav>\s*<\/div>/s', $html, $m);
    expect($m)->not->toBe([]);

    return $m[0];
};

it('puts the logo first, the five page anchors in the centre and Sign in then Sign up on the right of the landing header', function () use ($header) {
    $h = $header((string) $this->get('/')->assertOk()->getContent());
    $brand = strpos($h, 'wb-bar__brand');
    $nav = strpos($h, 'class="wb-hd__nav"');
    $actions = strpos($h, 'class="wb-hd__actions"');
    preg_match('/<nav class="wb-hd__nav"[^>]*>(.*?)<\/nav>/s', $h, $n);
    preg_match_all('/href="(#[a-z]+)"/', $n[1], $anchors);

    expect($brand)->toBeLessThan($nav)->and($nav)->toBeLessThan($actions)
        ->and($n[0])->toContain('aria-label="Main"')
        ->and($anchors[1])->toBe(['#how', '#product', '#roles', '#safety', '#rob'])
        ->and($h)->toMatch('/<a class="wb-hd__signin" href="[^"]*sign-in">\s*Sign in\s*<\/a>/')
        ->and($h)->toMatch('/<a class="wb-hd__signup" data-warm href="[^"]*sign-up">\s*Sign up\s*<\/a>/')
        ->and(strpos($h, 'wb-hd__signin'))->toBeLessThan(strpos($h, 'wb-hd__signup'));
});

it('gives the landing a Menu button that names its state and a hidden full-screen panel with the nav and Sign in', function () use ($header, $panel) {
    $html = (string) $this->get('/')->assertOk()->getContent();
    $h = $header($html);
    $p = $panel($html);

    expect($h)->toMatch('/<button type="button" class="wb-hd__menu" data-wk-menu-button aria-expanded="false" aria-controls="wk-site-menu" aria-label="Menu">/')
        ->and($p)->toContain('id="wk-site-menu"')->and($p)->toMatch('/<div class="wb-hd__panel" id="wk-site-menu"[^>]*\bhidden\b/')
        ->and($p)->toContain('data-wk-menu-close')->and($p)->toContain('aria-label="Close menu"')
        ->and($p)->toContain('href="#how"')->and($p)->toContain('href="#rob"')
        ->and($p)->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and(strpos($html, 'id="wk-site-menu"'))->toBeLessThan(strpos($html, '</header>'))
        ->and($html)->toContain('<script src="/js/site-menu.js" defer></script>');
});

it('keeps logo left and Sign in, Sign up right on a page with no nav, and draws no Menu button there', function (string $route) use ($header) {
    $html = (string) $this->get(route($route, [], false))->assertOk()->getContent();
    $h = $header($html);

    expect(strpos($h, 'wb-bar__brand'))->toBeLessThan(strpos($h, 'wb-hd__actions'))
        ->and($h)->toContain('wb-hd__row')->and($h)->toContain('wk-auth-links')
        ->and($h)->not->toContain('wb-hd__nav')->and($h)->not->toContain('data-wk-menu-button')
        ->and(strpos($h, 'wk-auth-links'))->toBeGreaterThan(strpos($h, 'wb-hd__actions'));
})->with(['warden-kobo.member.signup', 'warden-kobo.member.signin', 'warden-kobo.judge.signup', 'about']);

it('centres a member\'s nav in the header and puts the same links in the menu panel', function () use ($header, $panel) {
    $html = (string) $this->actingAs(Members::make('Ada'))->get('/deals')->assertOk()->getContent();
    $h = $header($html);
    $p = $panel($html);

    expect(strpos($h, 'wb-bar__brand'))->toBeLessThan(strpos($h, 'wb-hd__nav'))
        ->and(strpos($h, 'wb-hd__nav'))->toBeLessThan(strpos($h, 'wb-hd__actions'))
        ->and($h)->toContain('aria-label="'.__('accounts.nav.label').'"')->and($h)->toContain('aria-current="page"')
        ->and($h)->toContain('data-wk-menu-button')
        ->and($p)->toContain('href="/deals"')->and($p)->toContain('href="/inbox"')->and($p)->toContain('href="/drivers"')->and($p)->toContain('href="/profile"')
        ->and($html)->toContain('<script src="/js/site-menu.js" defer></script>');
});

it('serves the package\'s site-menu.js unchanged: aria-expanded, Esc, link click, focus in and back, the page behind inert', function () {
    $source = base_path('../packages/warden-kobo/resources/js/site-menu.js');
    $js = (string) file_get_contents($source);

    expect(public_path('js/site-menu.js'))->toBeFile()
        ->and(file_get_contents(public_path('js/site-menu.js')))->toBe($js)
        ->and($js)->toContain('aria-expanded')->toContain("'Escape'")->toContain('.inert')->toContain('.focus()')
        ->and($js)->toContain('(min-width: 900px)')
        ->and((string) file_get_contents(base_path('composer.json')))->toContain('site-menu.js');
});

it('lays the header out on one three-column row from 900px and hides the nav and Sign in behind Menu below it, tokens only', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch('/\.wb-hd__row \{[^}]*display: grid;[^}]*grid-template-columns: minmax\(0, 1fr\) auto minmax\(0, 1fr\)/')
        ->and($css)->toMatch('/@media \(max-width: 899px\) \{[^@]*\.wb-hd__nav \{ display: none; \}/')
        ->and($css)->toMatch('/@media \(min-width: 900px\) \{[^@]*\.wb-hd__menu, \.wb-hd__panel \{ display: none !important; \}/')
        ->and($css)->toMatch('/\.wb-hd__panel \{[^}]*position: fixed; inset: 0;/');
    preg_match_all('/\.wb-hd[^{]*\{([^}]*)\}/', $css, $rules);
    expect(implode("\n", $rules[1]))->not->toMatch('/#[0-9a-f]{3,8}\b|rgb\(/i');
});
