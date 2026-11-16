<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Workspace\JudgeSignup;

// 8.3: the package mounts the judge sign-up and sign-in routes and views (S1) for both apps.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('warden-kobo.judge.access_code', 'kiroween-sample-code');
    config()->set('warden-kobo.judge.home', '/');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    app()->instance(JudgeSignup::REAL_CLOCK, new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z')));
});

it('mounts named judge routes', function (string $name) {
    expect(Route::has($name))->toBeTrue();
})->with(['warden-kobo.judge.signup', 'warden-kobo.judge.signup.store', 'warden-kobo.judge.login', 'warden-kobo.judge.login.store', 'warden-kobo.judge.logout']);

it('renders the S1 sign-up form with access code, judge name and password and no email field', function () {
    $html = $this->get(route('warden-kobo.judge.signup'))->assertOk()->getContent();

    expect($html)->toContain('name="access_code"')
        ->toContain('name="name"')
        ->toContain('name="password"')
        ->toContain('Access code')
        ->not->toContain('type="email"');
});

it('signs up over HTTP, logs the judge in and redirects home', function () {
    $this->post(route('warden-kobo.judge.signup.store'), [
        'access_code' => 'kiroween-sample-code', 'name' => 'Ada', 'password' => 'password-one',
    ])->assertRedirect('/');

    $this->assertAuthenticated();
    expect(DB::table('users')->where('name', 'Ada')->value('kind'))->toBe('judge');
});

it('stays signed out on a wrong code', function () {
    $this->from(route('warden-kobo.judge.signup'))->post(route('warden-kobo.judge.signup.store'), [
        'access_code' => 'nope', 'name' => 'Ada', 'password' => 'password-one',
    ])->assertSessionHasErrors('access_code');

    $this->assertGuest();
    expect(DB::table('users')->count())->toBe(0);
});

it('sends GET /judge to the sign-up form instead of a 404', function () {
    $this->get('/judge')->assertRedirect(route('warden-kobo.judge.signup'));
});
