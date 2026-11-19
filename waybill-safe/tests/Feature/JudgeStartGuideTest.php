<?php

declare(strict_types=1);

uses(Illuminate\Foundation\Testing\DatabaseMigrations::class);

// S1 judge access: a short "Start here in 3 steps" guide above the form. Words come from lang/en/judge.php.
it('shows a three-step Start here guide on the judge access screen', function () {
    $steps = trans('judge.start.steps');

    expect(trans('judge.start.title'))->toBe('Start here in 3 steps')->and($steps)->toBeArray()->toHaveCount(3);

    $html = $this->get('/judge/signup')->assertOk()->assertSee('Start here in 3 steps')->getContent();

    foreach ($steps as $step) {
        expect($html)->toContain(e($step));
    }
    expect(substr_count($html, 'wk-judge__guide-step'))->toBe(3);
});

it('tells the judge each app needs its own sign-up with the same code, and ends on Break It', function () {
    $steps = trans('judge.start.steps');

    expect($steps[0])->toContain('access code')
        ->and($steps[1])->toContain('own sign-up')->toContain('same code')
        ->and($steps[2])->toContain(trans('console.start.new_deal'))->toContain('Break It');
});

it('keeps the guide off the sign-in screen and never prints an access code value', function () {
    $this->get('/judge/login')->assertOk()->assertDontSee('Start here in 3 steps');

    $html = $this->get('/judge/signup')->getContent();
    expect($html)->not->toContain((string) config('warden-kobo.judge.access_code') ?: "\0");
});

it('does not name the other app in the guide', function () {
    $text = implode(' ', (array) trans('judge.start.steps')).trans('judge.start.title');

    expect($text)->not->toContain('WaybillSafe')->not->toContain('InputRun');
});
