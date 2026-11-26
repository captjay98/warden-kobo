<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Workspace\AccessClosedException;
use WardenKobo\Workspace\AccountCapReachedException;
use WardenKobo\Workspace\InvalidAccessCodeException;
use WardenKobo\Workspace\InvalidCredentialsException;
use WardenKobo\Workspace\JudgeLimits;
use WardenKobo\Workspace\JudgeNameTakenException;
use WardenKobo\Workspace\JudgeSignup;
use WardenKobo\Workspace\SampleDealSeeder;
use WardenKobo\Workspace\TooManyAttemptsException;
use WardenKobo\Workspace\Workspace;

// 8.3 (R16.8-R16.11, design 12): shared access code, name + password, no email, own workspace and sample deal.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('warden-kobo.judge.access_code', 'kiroween-sample-code');
    config()->set('warden-kobo.judge.max_accounts', 40);
    config()->set('warden-kobo.judge.access_until', '2027-01-30T00:00:00Z');
    app()->instance(JudgeSignup::REAL_CLOCK, new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z')));
    RateLimiter::clear('wk-judge');
});

function wkSignup(): JudgeSignup
{
    return app(JudgeSignup::class);
}

it('creates a judge user without an email, in their own workspace, with a hashed password', function () {
    $judge = wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');

    $user = DB::table('users')->where('id', $judge->userId)->first();
    expect($user->kind)->toBe('judge')->and($user->email)->toBeNull()->and($user->name)->toBe('Ada')
        ->and(Hash::check('password-one', $user->password))->toBeTrue()->and($user->password)->not->toContain('password-one')
        ->and((int) $user->workspace_id)->toBe($judge->workspaceId)
        ->and(Workspace::find($judge->workspaceId)->is_owner)->toBeFalse();
});

it('refuses a wrong code and creates nothing', function () {
    expect(fn () => wkSignup()->signUp('nope', 'Ada', 'password-one', '10.0.0.1'))->toThrow(InvalidAccessCodeException::class);

    expect(DB::table('users')->count())->toBe(0)->and(DB::table('workspaces')->count())->toBe(0);
});

it('refuses a code that differs only in length or case (exact compare)', function (string $code) {
    expect(fn () => wkSignup()->signUp($code, 'Ada', 'password-one', '10.0.0.1'))->toThrow(InvalidAccessCodeException::class);
})->with(['KIROWEEN-SAMPLE-CODE', 'kiroween-sample-cod', 'kiroween-sample-code ']);

it('refuses everything when no access code is configured', function () {
    config()->set('warden-kobo.judge.access_code', '');

    expect(fn () => wkSignup()->signUp('', 'Ada', 'password-one', '10.0.0.1'))->toThrow(InvalidAccessCodeException::class);
});

it('closes at the configured instant on the real clock, not the Time Machine', function () {
    app()->instance(JudgeSignup::REAL_CLOCK, new FakeClock(CarbonImmutable::parse('2027-01-29T23:59:59Z')));
    wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');

    app()->instance(JudgeSignup::REAL_CLOCK, new FakeClock(CarbonImmutable::parse('2027-01-30T00:00:00Z')));
    expect(fn () => wkSignup()->signUp('kiroween-sample-code', 'Bo', 'password-one', '10.0.0.1'))->toThrow(AccessClosedException::class);
});

it('defaults to closing on 30 Jan 2027 00:00 UTC and to 200 accounts', function () {
    $defaults = require dirname(__DIR__, 2).'/config/warden-kobo.php';

    expect($defaults['judge']['access_until'])->toBe('2027-01-30T00:00:00Z')->and($defaults['judge']['max_accounts'])->toBe(200);
});

it('refuses the account over the cap', function () {
    config()->set('warden-kobo.judge.max_accounts', 2);
    wkSignup()->signUp('kiroween-sample-code', 'A1', 'password-one', '10.0.0.1');
    wkSignup()->signUp('kiroween-sample-code', 'A2', 'password-one', '10.0.0.2');

    expect(fn () => wkSignup()->signUp('kiroween-sample-code', 'A3', 'password-one', '10.0.0.3'))->toThrow(AccountCapReachedException::class);
});

it('keeps names unique ignoring case', function () {
    wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');

    expect(fn () => wkSignup()->signUp('kiroween-sample-code', 'aDa', 'password-two', '10.0.0.2'))->toThrow(JudgeNameTakenException::class);
    expect(DB::table('users')->count())->toBe(1);
});

it('throttles sign-up attempts by IP', function () {
    for ($i = 0; $i < 10; $i++) {
        try {
            wkSignup()->signUp('wrong', "n{$i}", 'password-one', '9.9.9.9');
        } catch (InvalidAccessCodeException) {
        }
    }

    expect(fn () => wkSignup()->signUp('kiroween-sample-code', 'Late', 'password-one', '9.9.9.9'))->toThrow(TooManyAttemptsException::class);
});

it('seeds a sample deal through the app-bound seeder, inside the judge workspace', function () {
    $seen = [];
    app()->instance(SampleDealSeeder::class, new class($seen) implements SampleDealSeeder {
        public function __construct(public array &$seen) {}

        public function seed(int $workspaceId): void
        {
            $this->seen[] = $workspaceId;
        }
    });

    $judge = wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');

    expect($seen)->toBe([$judge->workspaceId]);
});

it('signs in again by name and password, case-insensitively, and refuses a wrong password', function () {
    $judge = wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');

    expect(wkSignup()->authenticate('ADA', 'password-one', '10.0.0.5')->userId)->toBe($judge->userId);
    expect(fn () => wkSignup()->authenticate('Ada', 'wrong-password', '10.0.0.5'))->toThrow(InvalidCredentialsException::class);
});

it('limits live deals per judge by config and counts only deals still open', function () {
    $judge = wkSignup()->signUp('kiroween-sample-code', 'Ada', 'password-one', '10.0.0.1');
    config()->set('warden-kobo.judge.max_live_deals', 1);
    expect(JudgeLimits::canCreateDeal($judge->workspaceId))->toBeTrue();

    $draft = DB::table('warden_drafts')->insertGetId(['workspace_id' => $judge->workspaceId, 'token' => 'tok', 'payload' => '{}', 'payload_hash' => str_repeat('a', 64), 'proposer_ref' => 'p', 'expires_at' => '2030-01-01 00:00:00+00']);
    $deal = DB::table('escrow_deals')->insertGetId(['workspace_id' => $judge->workspaceId, 'draft_id' => $draft, 'state' => 'funded', 'created_at' => now(), 'updated_at' => now()]);
    expect(JudgeLimits::canCreateDeal($judge->workspaceId))->toBeFalse();

    DB::table('escrow_deals')->where('id', $deal)->update(['state' => 'completed_released']);
    expect(JudgeLimits::canCreateDeal($judge->workspaceId))->toBeTrue();
});
