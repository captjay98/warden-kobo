<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\JudgeLimits;
use WardenKobo\Workspace\JudgeSignup;

// R16.1, R16.11 (spec issue "Sample deal state", `git show 86c69fb:docs/spec-issues.md`): every judge workspace starts with one funded reference deal,
// ₦150,000 + ₦5,000, Jibowu to Kawo, made only through the package's public API.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_code', 'code-1');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

it('gives a new judge one funded reference deal that the console shows with its tape', function () {
    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');
    $judge = WkUser::findOrFail($account->userId);

    $deal = DB::table('escrow_deals')->where('workspace_id', $account->workspaceId)->get();
    expect($deal)->toHaveCount(1)->and($deal[0]->state)->toBe('funded');
    $draft = DB::table('warden_drafts')->where('id', $deal[0]->draft_id)->first();
    $payload = json_decode($draft->payload, true);
    expect($payload['total_minor'])->toBe(15_500_000)->and($payload['item']['amount_minor'])->toBe(15_000_000)
        ->and($payload['locations'])->toBe(['origin' => 'jibowu', 'destination' => 'kawo'])
        ->and(JudgeLimits::liveDeals($account->workspaceId))->toBe(1);

    $this->actingAs($judge)->get('/console')->assertOk()
        ->assertSee('funded')->assertSee($draft->ref)->assertSee($draft->payload_hash)
        ->assertSee('15,500,000 kobo');                 // the ledger tape holds the funding hold
});

it('keeps each judge\'s sample deal in their own workspace', function () {
    $a = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '10.0.0.1');
    $b = app(JudgeSignup::class)->signUp('code-1', 'Bola', 'password-one', '10.0.0.2');

    expect(DB::table('escrow_deals')->where('workspace_id', $a->workspaceId)->count())->toBe(1)
        ->and(DB::table('escrow_deals')->where('workspace_id', $b->workspaceId)->count())->toBe(1)
        ->and(DB::table('escrow_deals')->count())->toBe(2);
});

it('does not seed a deal that would push a new judge over the live-deal cap', function () {
    config()->set('warden-kobo.judge.max_live_deals', 0);

    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');

    expect(DB::table('escrow_deals')->where('workspace_id', $account->workspaceId)->count())->toBe(0)
        ->and(JudgeLimits::liveDeals($account->workspaceId))->toBe(0);
});
