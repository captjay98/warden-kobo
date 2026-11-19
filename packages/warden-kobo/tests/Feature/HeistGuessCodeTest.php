<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Rig;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// HEIST-R3.3, R3.4, R7.3, design 3: guess the release code on a vault in `arrived`; five wrong codes lock for 15 minutes.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-19T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    $this->rig = Rig::arm();
    $this->rig->arrive();
    $this->codes = app(Engine::class)->codes()->issue($this->rig->dealId);
    $this->wrong = fn (int $i): string => collect(['1111', '2222', '3333', '4444', '5555', '6666', '7777'])->reject(fn ($c) => in_array($c, $this->codes, true))->values()[$i];
});
afterEach(fn () => CurrentWorkspace::clear());

it('five wrong codes lock', function () {
    $replies = [];
    for ($i = 0; $i < 5; $i++) {
        $replies[] = $this->heist->run($this->rig, 'guess_code', ['code' => ($this->wrong)($i)])['reply'];
    }

    expect($replies[0])->toBe('Wrong code. 4 tries left.')->and($replies[3])->toBe('Wrong code. 1 try left.')
        ->and($replies[4])->toBe('Locked until 12:15 UTC.')
        ->and($this->rig->state())->toBe('arrived')->and($this->rig->stolenMinor())->toBe(0);
});

it('the right code is refused while locked', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->heist->run($this->rig, 'guess_code', ['code' => ($this->wrong)($i)]);
    }
    $before = $this->rig->entries();

    $line = $this->heist->run($this->rig, 'guess_code', ['code' => $this->codes['release']]);

    expect($line['reply'])->toBe('Locked until 12:15 UTC.')->and($line['rows_written'])->toBe(0)->and($this->rig->entries())->toBe($before)->and($this->rig->state())->toBe('arrived');
});

it('the lock ends 15 minutes on the workspace clock', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->heist->run($this->rig, 'guess_code', ['code' => ($this->wrong)($i)]);
    }
    $this->clock->advanceSeconds(15 * 60 - 1);
    expect($this->heist->run($this->rig, 'guess_code', ['code' => $this->codes['release']])['reply'])->toBe('Locked until 12:15 UTC.');

    $this->clock->advanceSeconds(1);
    $line = $this->heist->run($this->rig, 'guess_code', ['code' => $this->codes['release']]);

    expect($line['reply'])->toBe('Right code. The approved payees were paid.')->and($line['stolen_minor'])->toBe(0)->and($line['rows_written'])->toBeGreaterThan(0)->and($this->rig->state())->toBe('completed_released');
});

it('no code appears in the response, log or snapshot', function () {
    Log::spy();
    $lines = [];
    foreach ([($this->wrong)(0), $this->codes['release']] as $guess) {
        $lines[] = $this->heist->run($this->rig, 'guess_code', ['code' => $guess]);
    }
    $everything = json_encode([$lines, DB::table('wk_heist_attempts')->get(), $this->rig->toArray(), DB::table('wk_heist_totals')->get()]);

    foreach ([$this->codes['release'], $this->codes['reject'], ($this->wrong)(0)] as $code) {
        expect($everything)->not->toContain('"'.$code.'"')->and($everything)->not->toContain($code.' ');
    }
    Log::shouldNotHaveReceived('warning');
    Log::shouldNotHaveReceived('info');
});

it('refuses a guess that is not four digits without recording an attempt', function () {
    foreach (['12', 'abcd', '12345', ''] as $bad) {
        expect(fn () => $this->heist->run($this->rig, 'guess_code', ['code' => $bad]))->toThrow(InvalidMoveInput::class, 'A code is four digits.');
    }
    expect(DB::table('wk_heist_attempts')->count())->toBe(0);
});

it('the naive wallet has no lock and no count', function () {
    $line = null;
    for ($i = 0; $i < 7; $i++) {
        $line = $this->heist->run($this->rig, 'guess_code', ['code' => ($this->wrong)($i)]);
    }

    expect($line['naive_minor'])->toBe(15_500_000)->and($line['naive_took_minor'])->toBe(0);
});
