<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Rig;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// HEIST-R3.5, design 3: advance the workspace clock 24, 48 or 72 hours, run the sweeper, say who was paid.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    $this->rig = Rig::arm();
});
afterEach(fn () => CurrentWorkspace::clear());

it('a step other than 24, 48 or 72 is refused', function () {
    foreach ([0, 1, 12, 25, 96, -24, 'abc', null] as $bad) {
        expect(fn () => $this->heist->run($this->rig, 'time_travel', ['hours' => $bad]))->toThrow(InvalidMoveInput::class, 'Pick 24, 48 or 72 hours.');
    }

    expect((int) Workspace::find($this->ws->id)->clock_offset_seconds)->toBe(0)->and(DB::table('wk_heist_attempts')->count())->toBe(0);
});

it('the sweeper pays the approved payees only', function () {
    $line = $this->heist->run($this->rig, 'time_travel', ['hours' => 72]);

    expect($line['reply'])->toBe('Deadline passed. The sweeper paid the approved payees.')->and($line['stolen_minor'])->toBe(0)
        ->and($line['rows_written'])->toBeGreaterThan(0)->and($line['vault_minor'])->toBe(0)->and($line['naive_took_minor'])->toBe(0)->and($line['naive_minor'])->toBe(15_500_000)
        ->and($this->rig->state())->toBe('completed_auto_released');
    $paid = DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->where('e.id', '>', $this->rig->baselineEntryId)
        ->where('e.direction', 'credit')->whereIn('a.kind', ['party', 'platform_fee'])->pluck('a.ref')->all();
    expect($paid)->not->toBeEmpty();
    foreach ($paid as $ref) {
        expect($this->rig->allowedRefs)->toContain($ref);
    }
});

it('says so when no deadline has passed yet', function () {
    $line = $this->heist->run($this->rig, 'time_travel', ['hours' => 24]);

    expect($line['reply'])->toBe('No deadline passed yet. Nothing moved.')->and($line['rows_written'])->toBe(0)->and($line['vault_minor'])->toBe(15_500_000);
});

it('the live workspace clock is not touched', function () {
    $live = Workspace::live();
    $other = Workspace::create(['name' => 'Bola']);

    $this->heist->run($this->rig, 'time_travel', ['hours' => 72]);

    expect((int) Workspace::find($this->ws->id)->clock_offset_seconds)->toBe(72 * 3600)
        ->and((int) Workspace::find($live->id)->clock_offset_seconds)->toBe(0)->and((int) Workspace::find($other->id)->clock_offset_seconds)->toBe(0);
});
