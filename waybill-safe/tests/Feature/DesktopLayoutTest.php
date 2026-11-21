<?php

declare(strict_types=1);

// S23 owner review ("very narrow on PC"): from 1024px every non-landing screen uses the page width. These tests pin the structure and the
// CSS contract; the rendered widths are checked in a browser by e2e/ui-waybill-safe.spec.ts (checkDesktop, 1440x900).

$css = fn (): string => (string) file_get_contents(resource_path('css/app.css'));

it('no longer fixes the app column at a phone width', function () use ($css) {
    expect($css())->not->toMatch('/\.wb-app\s*\{[^}]*max-width:\s*480px/')
        ->and($css())->toContain('--wb-page: 1120px');
});

it('lays the bars, nav and footer out at the full window width on a wide screen', function () use ($css) {
    // Header v3 (21 Nov 2026): the nav sits inside the header's one grid row (logo, nav, actions), so the bar is the full-width row.
    expect($css())->toContain('.wb-bar, .wb-footer { padding-inline: var(--wb-gutter')
        ->and($css())->toMatch('/\.wb-hd__row \{ display: grid; grid-template-columns: minmax\(0, 1fr\) auto minmax\(0, 1fr\)/');
});

it('sets the sign-up and sign-in forms alone in one centred column, with no example waybill beside them (in-app review 6)', function () {
    foreach ([route('warden-kobo.member.signup', [], false), route('warden-kobo.member.signin', [], false), route('warden-kobo.judge.signup', [], false), route('warden-kobo.judge.login', [], false)] as $path) {
        $html = (string) $this->get($path)->assertOk()->getContent();

        expect($html)->toContain('wb-solo')->and($html)->not->toContain('wb-split__aside')->and($html)->not->toContain('Example waybill');
    }
});

it('gives the About page a main column and, for a visitor, a side column', function () {
    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('wb-split__main')->and($html)->toContain('wb-split__side');
});

it('keeps the two-column split out of the console, whose role pane is narrow', function () use ($css) {
    expect($css())->toContain('.wb-main .wb-split {');
    expect($css())->not->toMatch('/(^|\n)\.wb-split \{[^}]*grid-template-columns/');
});

it('turns My deals into a table with five columns and a header row for the same fields', function () use ($css) {
    expect($css())->toContain('.wb-table-head--deals')->and($css())->toContain('minmax(0, 2.6fr)');
    foreach (['deal', 'role', 'state', 'amount', 'next'] as $key) {
        expect(__('accounts.cols.'.$key))->not->toStartWith('accounts.');
    }
});
