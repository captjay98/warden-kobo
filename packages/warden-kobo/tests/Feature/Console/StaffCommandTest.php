<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\BufferedOutput;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 10.6f (R28.7): the deploy seeds the sample staff accounts through warden:member and warden:grant. Each password comes from
// the function's environment (an SSM secret on the deploy), is used once and is never printed, logged or stored in clear.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    app()->instance(Engine::BASE_CLOCK, new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z')));
    Schema::create('catalog_sources', function ($t) {
        $t->id();
        $t->unsignedBigInteger('workspace_id');
        $t->string('name');
    });
    $ws = Workspace::live()->id;
    DB::table('catalog_sources')->insert([['workspace_id' => $ws, 'name' => 'North'], ['workspace_id' => $ws, 'name' => 'South']]);
    config()->set('warden-kobo.staff', [
        ['name' => 'Gate Staff', 'phone' => '08031110001', 'password_env' => 'WK_TEST_PW_ONE', 'grants' => [['role' => 'origin', 'scope' => 'north']]],
        ['name' => 'Arbiter', 'phone' => '08031110002', 'password_env' => 'WK_TEST_PW_TWO', 'grants' => [['role' => 'resolver']]],
        ['name' => 'Source Staff', 'phone' => '08031110003', 'password_env' => 'WK_TEST_PW_THREE', 'grants' => [['role' => 'seller', 'scope' => ['from' => 'catalog_sources', 'where' => ['name' => 'South'], 'prefix' => 'source:']]]],
    ]);
    foreach (['ONE' => 'pw-one-aaaaaa', 'TWO' => 'pw-two-bbbbbb', 'THREE' => 'pw-three-cccc'] as $k => $v) {
        $_SERVER["WK_TEST_PW_{$k}"] = $v;
    }
});
afterEach(function () {
    foreach (['ONE', 'TWO', 'THREE'] as $k) {
        unset($_SERVER["WK_TEST_PW_{$k}"]);
    }
});

it('creates each staff member with the password from the environment and their grants', function () {
    expect(Artisan::call('warden:staff'))->toBe(0);

    $one = DB::table('users')->where('phone', '+2348031110001')->first();
    expect($one)->not->toBeNull()->and(Hash::check('pw-one-aaaaaa', $one->password))->toBeTrue()->and($one->phone_verified_at)->not->toBeNull();
    expect(DB::table('wk_grants')->where('user_id', $one->id)->get(['role', 'scope_ref'])->map(fn ($g) => [$g->role, $g->scope_ref])->all())->toBe([['origin', 'north']]);
    $arbiter = DB::table('users')->where('phone', '+2348031110002')->value('id');
    expect(DB::table('wk_grants')->where('user_id', $arbiter)->first()->role)->toBe('resolver');
    $source = DB::table('users')->where('phone', '+2348031110003')->value('id');
    $southId = DB::table('catalog_sources')->where('name', 'South')->value('id');
    expect(DB::table('wk_grants')->where('user_id', $source)->value('scope_ref'))->toBe("source:{$southId}");
});

it('never prints a password', function () {
    $out = new BufferedOutput();
    Artisan::call('warden:staff', [], $out);
    $out = $out->fetch();

    expect($out)->toContain('Gate Staff: ready.');
    foreach (['pw-one-aaaaaa', 'pw-two-bbbbbb', 'pw-three-cccc'] as $secret) {
        expect($out)->not->toContain($secret);
    }
});

it('changes nothing on a second run, not even a password', function () {
    Artisan::call('warden:staff');
    $before = [DB::table('users')->orderBy('id')->pluck('password', 'phone')->all(), DB::table('wk_grants')->count()];
    $_SERVER['WK_TEST_PW_ONE'] = 'a-different-password';

    expect(Artisan::call('warden:staff'))->toBe(0);

    expect([DB::table('users')->orderBy('id')->pluck('password', 'phone')->all(), DB::table('wk_grants')->count()])->toBe($before);
});

it('fails, naming the variable and not the value, when a password is missing or too short', function () {
    unset($_SERVER['WK_TEST_PW_TWO']);
    $_SERVER['WK_TEST_PW_THREE'] = 'sh0rt-x';

    $buffer = new BufferedOutput();
    $exit = Artisan::call('warden:staff', [], $buffer);
    $out = $buffer->fetch();

    expect($exit)->toBe(1)->and($out)->toContain('WK_TEST_PW_TWO')->toContain('WK_TEST_PW_THREE')->not->toContain('sh0rt-x');
    expect(DB::table('users')->where('phone', '+2348031110001')->exists())->toBeTrue()
        ->and(DB::table('users')->where('phone', '+2348031110002')->exists())->toBeFalse();
});
