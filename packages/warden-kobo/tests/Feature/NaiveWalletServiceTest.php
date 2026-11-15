<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

it('opens labelled wallets with a kobo balance', function () {
    $ws = LedgerSeed::workspace();
    $svc = new NaiveWalletService();

    $id = $svc->open($ws, 'buyer', 15_500_000);

    $row = DB::table('naive_wallets')->where('id', $id)->first();
    expect($row->label)->toBe('buyer')
        ->and((int) $row->balance_minor)->toBe(15_500_000)
        ->and((int) $row->workspace_id)->toBe($ws);
});

it('credits twice for a duplicate webhook: no idempotency', function () {
    $ws = LedgerSeed::workspace();
    $svc = new NaiveWalletService();
    $id = $svc->open($ws, 'seller', 0);

    $svc->credit($id, 15_500_000);
    $svc->credit($id, 15_500_000);

    expect($svc->balance($id))->toBe(31_000_000)
        ->and((int) DB::table('naive_wallets')->where('id', $id)->value('balance_minor'))->toBe(31_000_000);
});

it('pays on every call: a double release pays twice', function () {
    $ws = LedgerSeed::workspace();
    $svc = new NaiveWalletService();
    $escrow = $svc->open($ws, 'buyer', 15_500_000);
    $seller = $svc->open($ws, 'seller', 0);

    $svc->pay($escrow, $seller, 14_775_000);
    $svc->pay($escrow, $seller, 14_775_000);

    expect($svc->balance($seller))->toBe(29_550_000)
        ->and($svc->balance($escrow))->toBe(15_500_000 - 29_550_000);
});

it('pays any wallet it is told, including an attacker wallet', function () {
    $ws = LedgerSeed::workspace();
    $svc = new NaiveWalletService();
    $escrow = $svc->open($ws, 'buyer', 1_000_000);
    $attacker = $svc->open($ws, 'attacker', 0);

    $svc->pay($escrow, $attacker, 1_000_000);

    expect($svc->balances($ws))->toBe(['buyer' => 0, 'attacker' => 1_000_000]);
});

it('refuses non-positive amounts, unknown wallets and unknown labels', function () {
    $ws = LedgerSeed::workspace();
    $svc = new NaiveWalletService();
    $id = $svc->open($ws, 'buyer', 0);

    expect(fn () => $svc->credit($id, 0))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $svc->credit(999_999, 5))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $svc->open($ws, 'mallory', 0))->toThrow(InvalidArgumentException::class);
});

it('keeps workspaces apart when reading balances', function () {
    $a = LedgerSeed::workspace();
    $b = LedgerSeed::workspace();
    $svc = new NaiveWalletService();
    $svc->open($a, 'buyer', 5);
    $svc->open($b, 'buyer', 9);

    expect($svc->balances($a))->toBe(['buyer' => 5])->and($svc->balances($b))->toBe(['buyer' => 9]);
});
