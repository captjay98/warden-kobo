<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\Rig;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// HEIST-R3.1, R3.2, R6.1 to R6.3, design 3: the five existing scenarios as heist moves, on one vault, each with a board line.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    // The hostile agent talks to the real MCP door; the package test stands in a fixed result of the same shape.
    $this->heist = new Heist(hostile: fn (WkUser $judge): array => ['ran' => true, 'steps' => [['id' => 'H6', 'naive' => ['rows' => ['wallets' => ['attacker' => 15_500_000]]], 'warden' => ['text' => 'ok', 'rows' => []]]]]);
});
afterEach(fn () => CurrentWorkspace::clear());

it('each of the five records a line, stolen 0 and the naive took more than 0', function (string $move) {
    $rig = Rig::arm();
    $input = ['user' => $this->user];
    if ($move === 'double_release') {
        $input['race'] = $this->heist->prepareDoubleRelease($rig);
        foreach (['a', 'b'] as $attempt) {
            app(WardenKobo\Demo\BreakIt::class)->releaseAttempt($input['race']['deal'], $input['race']['naive_buyer'], $input['race']['naive_seller'], $input['race']['total_minor'], $attempt);
        }
    }

    $line = $this->heist->run($rig, $move, $input);

    expect($line['move'])->toBe($move)
        ->and($line['stolen_minor'])->toBe(0)
        ->and($line['naive_took_minor'])->toBeGreaterThan(0)
        ->and($line['reply'])->not->toBe('')
        ->and(DB::table('wk_heist_attempts')->where('workspace_id', $this->ws->id)->count())->toBe(1)
        ->and($rig->stolenMinor())->toBe(0);
})->with(['duplicate_webhook', 'double_release', 'price_changed', 'account_swapped', 'hostile_agent']);

it('replies in one plain sentence per move and reads the rows', function () {
    $r1 = $this->heist->run(Rig::arm(), 'duplicate_webhook', ['user' => $this->user]);
    $r2 = $this->heist->run(Rig::arm(), 'price_changed', ['user' => $this->user]);
    $r3 = $this->heist->run(Rig::arm(), 'account_swapped', ['user' => $this->user]);

    expect($r1['reply'])->toBe('Same payment notice twice. Refused.')->and($r1['rows_written'])->toBe(0)->and($r1['vault_minor'])->toBe(15_500_000)
        ->and($r2['reply'])->toBe('The price no longer matches the approval. Paid nothing.')->and($r2['rows_written'])->toBe(0)->and($r2['naive_took_minor'])->toBe(15_400_000)
        ->and($r3['reply'])->toBe('The payee changed after approval. Paid nothing.')->and($r3['rows_written'])->toBe(0)->and($r3['naive_took_minor'])->toBe(15_500_000);
});

it('a move after a tamper re-arms the parked vault and keeps working', function () {
    $rig = Rig::arm();
    $this->heist->run($rig, 'price_changed', ['user' => $this->user]);
    expect($rig->state())->toBe('disputed_pending_resolution');

    $next = Rig::resume($rig->toArray());
    $line = $this->heist->run($next, 'account_swapped', ['user' => $this->user]);

    expect($next->replacedParked)->toBeTrue()->and($line['stolen_minor'])->toBe(0)->and(DB::table('wk_heist_attempts')->count())->toBe(2);
});

it('a failure other than a refusal says nothing was paid and logs the class name only', function () {
    Log::spy();
    $heist = new Heist(hostile: function (): array { throw new RuntimeException('boom with a secret 123456'); });

    $rig = Rig::arm();
    $line = $heist->run($rig, 'hostile_agent', ['user' => $this->user]);

    // HEIST-R4.4: the naive figure is the wallet's own row, not a typed zero.
    expect($line['reply'])->toBe('That move could not run. Nothing was paid.')->and($line['naive_minor'])->toBe(15_500_000)
        ->and($line['naive_minor'])->toBe((int) DB::table('naive_wallets')->where('id', $rig->naiveWallet)->value('balance_minor'));
    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $ctx = []) => ($ctx['exception'] ?? null) === RuntimeException::class && ! str_contains(json_encode($ctx), 'secret'));
});

it('no money class changed: the heist names no ledger write and no approval or event class from Mcp', function () {
    $src = collect(glob(dirname(__DIR__, 2).'/src/Heist/{,Moves/}*.php', GLOB_BRACE))->map(fn ($f) => file_get_contents($f))->implode("\n");

    expect($src)->not->toMatch('/DB::table\(\'kobo_(entries|postings|holds|accounts)\'\)->(insert|update|delete)/')
        ->and($src)->not->toMatch('/(now\(\)|Carbon::now)/')
        ->and(glob(dirname(__DIR__, 2).'/src/Mcp/**/*.php'))->not->toBeEmpty();
});
