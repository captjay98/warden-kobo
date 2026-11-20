<?php

declare(strict_types=1);

// Cold start: the first form after an idle spell can take about 20 s, so every sign-up and sign-in form carries a reserved,
// hidden "waking up" line and disables its button while it waits. Plain forms use /js/warm.js; Livewire forms use wire:loading.

$line = 'Waking up the database. This can take up to 20 seconds after a quiet spell.';

it('puts a hidden waking line and the submit guard on the plain judge forms', function (string $route) use ($line) {
    $html = (string) $this->get(route($route, [], false))->assertOk()->getContent();

    expect($html)->toContain('data-wk-wake')
        ->and($html)->toContain('data-wk-wake-line')
        ->and($html)->toContain($line)
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->not->toContain('wk-wake--on')
        ->and($html)->toContain('/js/warm.js');
})->with(['warden-kobo.judge.signup', 'warden-kobo.judge.login']);

it('puts a hidden waking line and wire:loading on the Livewire member forms', function (string $route) use ($line) {
    $html = (string) $this->get(route($route, [], false))->assertOk()->getContent();

    expect($html)->toContain('data-wk-wake-line')
        ->and($html)->toContain($line)
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->toContain('wire:loading.delay.longest.class="wk-wake--on"')
        ->and($html)->toContain('wire:loading.attr="disabled"')
        ->and($html)->not->toMatch('/(?<![.\w:-])class="[^"]*wk-wake--on/');
})->with(['warden-kobo.member.signup', 'warden-kobo.member.signin']);

it('styles the line with reserved space and the script handles the submit', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));
    $js = (string) file_get_contents(base_path('../packages/warden-kobo/resources/js/warm.js'));

    expect($css)->toContain('.wk-wake')->and($css)->toContain('.wk-wake--on')
        ->and($js)->toContain('data-wk-wake')->and($js)->toContain('1500')
        ->and((string) file_get_contents(public_path('js/warm.js')))->toBe($js)
        ->and((string) file_get_contents(public_path('css/app.css')))->toBe($css);
});
