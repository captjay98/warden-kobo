<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\JudgeSignup;

// A new MaiGida judge lands on /console with one funded sample hold (R16.1).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_code', 'code-1');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(function (): void {
    CurrentWorkspace::clear();
    \Livewire\Livewire::flushState(); // the console render marks Livewire's assets as injected for later tests' pages
});

it('gives a new judge one funded sample hold that the console shows', function (): void {
    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');
    $judge = WkUser::findOrFail($account->userId);

    $deals = DB::table('escrow_deals')->where('workspace_id', $account->workspaceId)->get();
    expect($deals)->toHaveCount(1)->and($deals[0]->state)->toBe('funded');
    $draft = DB::table('warden_drafts')->where('id', $deals[0]->draft_id)->first();

    CurrentWorkspace::clear();
    $this->actingAs($judge)->get('/console')->assertOk()
        ->assertSee('funded')->assertSee($draft->ref)
        ->assertDontSee('No deal yet')->assertSee('Open the MaiGida app');
});

it('keeps each judge\'s sample hold in their own workspace', function (): void {
    $a = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '10.0.0.1');
    $b = app(JudgeSignup::class)->signUp('code-1', 'Bola', 'password-one', '10.0.0.2');

    expect(DB::table('escrow_deals')->where('workspace_id', $a->workspaceId)->count())->toBe(1)
        ->and(DB::table('escrow_deals')->where('workspace_id', $b->workspaceId)->count())->toBe(1);
});

it('does not seed a hold that would push a new judge over the live-deal cap', function (): void {
    config()->set('warden-kobo.judge.max_live_deals', 0);
    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');

    expect(DB::table('escrow_deals')->where('workspace_id', $account->workspaceId)->count())->toBe(0);
});

it('still signs the judge up when the sample hold cannot be built', function (): void {
    DB::table('state_rule_packs')->delete(); // the quote check inside the letting path needs a rule pack
    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');

    expect(WkUser::find($account->userId))->not->toBeNull()
        ->and(DB::table('escrow_deals')->where('workspace_id', $account->workspaceId)->count())->toBe(0);
});
