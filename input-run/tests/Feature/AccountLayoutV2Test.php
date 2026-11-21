<?php

declare(strict_types=1);

// Account screens v2 (21 Nov 2026): one narrow column, a line saying what the account is for, a phone format hint,
// a route for judges, Sign in / Sign up in the header, and no blank space reserved under the button.

it('gives the member sign-up and sign-in one narrow column with context, a phone hint and a judge route', function (string $route) {
    $html = (string) $this->get(route($route, [], false))->assertOk()->getContent();

    expect($html)->toContain('wk-auth')
        ->and($html)->toContain('wk-account__lead')
        ->and($html)->toContain('0803 123 4567')
        ->and($html)->toContain('Judging Kiroween?')->and($html)->toMatch('/<a [^>]*href="[^"]*judge\/sign[^"]*"[^>]*>\s*Try the sandbox\s*<\/a>/')
        ->and($html)->toContain('No real SMS is sent in this sandbox.')
        ->and($html)->toContain(route('warden-kobo.judge.signup', [], false))
        ->and($html)->toContain('wk-auth-links')
        ->and($html)->not->toContain('wb-ticket__head');
})->with(['warden-kobo.member.signup', 'warden-kobo.member.signin']);

it('shares the layout with the judge screens and links back to member sign-up', function (string $route) {
    $html = (string) $this->get(route($route, [], false))->assertOk()->getContent();

    expect($html)->toContain('wk-auth')
        ->and($html)->toContain('wk-account__lead')
        ->and($html)->toContain('Not a judge?')->and($html)->toMatch('/<a [^>]*>\s*Create a member account\s*<\/a>/')
        ->and($html)->toContain('wk-auth-links');
})->with(['warden-kobo.judge.signup', 'warden-kobo.judge.login']);

it('reserves no space for the waking line and draws equal edges', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch('/\.wk-wake \{[^}]*display: none/')
        ->and($css)->toMatch('/\.wk-wake--on \{[^}]*display: flex/')
        ->and($css)->not->toMatch('/\.wk-wake \{[^}]*(visibility|min-height)/')
        ->and($css)->toContain('.wk-auth')
        ->and((string) file_get_contents(public_path('css/app.css')))->toBe($css);
});
