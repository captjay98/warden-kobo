<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// 10B.6: a testing-only command so the Playwright runs can get a connection token without the C4 drawer (12A.5).

uses(DatabaseMigrations::class);

function wkTokenJudge(): WkUser
{
    $ws = Workspace::create(['name' => 'Ada']);

    return WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
}

it('prints a working token for a judge, in the testing environment only', function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    wkTokenJudge();

    $code = Artisan::call('warden:testing-token', ['judge' => 'ada', 'ability' => 'mcp:test-agent']);
    $plain = trim(Artisan::output());

    expect($code)->toBe(0)->and($plain)->toMatch('/^\d+\|[A-Za-z0-9]{20,}$/')
        ->and(DB::table('personal_access_tokens')->count())->toBe(1);
});

it('refuses outside the testing environment and for an unknown judge', function () {
    wkTokenJudge();
    expect(Artisan::call('warden:testing-token', ['judge' => 'nobody', 'ability' => 'mcp:test-agent']))->toBe(1);

    app()->detectEnvironment(fn () => 'production');
    try {
        $code = Artisan::call('warden:testing-token', ['judge' => 'ada', 'ability' => 'mcp:test-agent']);
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
    expect($code)->toBe(1)->and(DB::table('personal_access_tokens')->count())->toBe(0);
});
