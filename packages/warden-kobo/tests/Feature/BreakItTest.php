<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 13.2 to 13.4 (R16.6, R10.3, R5.5, R6.8): Break It beside a deliberately wrong wallet; every number read back from rows.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    $ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    $this->breakIt = new BreakIt(app(Engine::class), new DemoAdapter($resolver), new NaiveWalletService());
});
afterEach(fn () => CurrentWorkspace::clear());

it('scenario 1: the duplicate signed webhook credits the naive wallet twice and leaves the Kobo ledger unchanged', function () {
    $r = $this->breakIt->duplicateWebhook();

    expect($r['naive']['buyer_wallet_minor'])->toBe(2 * 15_500_000)->and($r['naive']['expected_minor'])->toBe(15_500_000)
        ->and($r['warden']['deliveries'])->toBe(['reconciled', 'duplicate, ignored'])
        ->and($r['warden']['webhook_rows'])->toBe(1)
        ->and($r['warden']['ledger_entries_after'])->toBe($r['warden']['ledger_entries_before'])
        ->and($r['warden']['hold_minor'])->toBe(15_500_000);
});

it('scenario 3a: price changed after approval, the naive side pays the new price and Warden writes zero rows', function () {
    $r = $this->breakIt->priceChanged();

    expect($r['naive']['paid_wallet_minor'])->toBe(15_000_000 + 400_000)
        ->and($r['warden']['refused_by'])->toBe('payload')->and($r['warden']['state'])->toBe('disputed_pending_resolution')
        ->and($r['warden']['ledger_entries_after'])->toBe($r['warden']['ledger_entries_before']);
});

it('scenario 3b: payout account swapped after approval, the naive side pays the attacker and Warden writes zero rows', function () {
    $r = $this->breakIt->accountSwapped();

    expect($r['naive']['paid_wallet_minor'])->toBe(15_500_000)
        ->and($r['warden']['refused_by'])->toBe('payout_account')->and($r['warden']['state'])->toBe('disputed_pending_resolution')
        ->and($r['warden']['ledger_entries_after'])->toBe($r['warden']['ledger_entries_before']);
    expect((int) DB::table('naive_wallets')->where('label', 'attacker')->value('balance_minor'))->toBe(15_500_000);
});

it('scenario 2: two release attempts, the naive side pays twice and Escrow gives one outcome and one refusal', function () {
    $rig = $this->breakIt->prepareRace();

    $a = $this->breakIt->releaseAttempt($rig['deal'], $rig['naive_buyer'], $rig['naive_seller'], $rig['total_minor'], 'a');
    $b = $this->breakIt->releaseAttempt($rig['deal'], $rig['naive_buyer'], $rig['naive_seller'], $rig['total_minor'], 'b');
    $rows = $this->breakIt->raceReadback($rig['deal'], $rig['naive_buyer'], $rig['naive_seller']);

    expect([$a['warden'], $b['warden']])->toContain('released')
        ->and(collect([$a['warden'], $b['warden']])->filter(fn ($o) => str_starts_with($o, 'refused'))->count())->toBe(1)
        ->and($rows['naive']['seller_wallet_minor'])->toBe(2 * $rig['total_minor'])->and($rows['naive']['buyer_wallet_minor'])->toBe(-$rig['total_minor'])
        ->and($rows['warden']['state'])->toBe('completed_released')->and($rows['warden']['hold_remaining_minor'])->toBe(0);
});

