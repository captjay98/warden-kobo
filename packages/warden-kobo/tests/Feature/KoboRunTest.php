<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Kobo\KoboException;
use WardenKobo\Kobo\LedgerTx;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

function wkKobo(int $ws): Kobo
{
    return new Kobo($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
}

function wkTransfer(int $from, int $to, int $amount): Closure
{
    return function (LedgerTx $tx) use ($from, $to, $amount): array {
        $tx->debit($from, $amount);
        $tx->credit($to, $amount);

        return ['moved_minor' => $amount];
    };
}

function wkCounts(): array
{
    return [DB::table('kobo_postings')->count(), DB::table('kobo_entries')->count()];
}

it('writes one posting with its entries and stores the result', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');

    $result = wkKobo($ws)->run('k1', 'transfer', wkTransfer($a, $b, 250));

    expect($result)->toBe(['moved_minor' => 250]);
    expect(wkCounts())->toBe([1, 2]);
    $posting = DB::table('kobo_postings')->first();
    expect($posting->operation)->toBe('transfer');
    expect(json_decode($posting->result, true))->toBe(['moved_minor' => 250]);
    expect(CarbonImmutable::parse($posting->created_at)->utc()->toIso8601ZuluString())->toBe('2026-11-15T12:00:00Z');
});

it('replays by key: returns the stored result, runs no callback and writes zero rows', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $kobo = wkKobo($ws);
    $kobo->run('k1', 'transfer', wkTransfer($a, $b, 250));
    $before = wkCounts();

    $calls = 0;
    $replayed = $kobo->run('k1', 'transfer', function () use (&$calls) {
        $calls++;

        return ['different' => true];
    });

    expect($replayed)->toBe(['moved_minor' => 250]);
    expect($calls)->toBe(0);
    expect(wkCounts())->toBe($before);
});

it('replays the same key five times with one posting in total', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    foreach (range(1, 5) as $_) {
        wkKobo($ws)->run('same', 'transfer', wkTransfer($a, $b, 7));
    }
    expect(wkCounts())->toBe([1, 2]);
});

it('scopes keys to the workspace', function () {
    $w1 = LedgerSeed::workspace();
    $w2 = LedgerSeed::workspace();
    wkKobo($w1)->run('k', 'transfer', wkTransfer(LedgerSeed::account($w1, 'a'), LedgerSeed::account($w1, 'b'), 1));
    wkKobo($w2)->run('k', 'transfer', wkTransfer(LedgerSeed::account($w2, 'a'), LedgerSeed::account($w2, 'b'), 2));
    expect(DB::table('kobo_postings')->count())->toBe(2);
});

it('rolls back everything when the callback throws', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');

    expect(fn () => wkKobo($ws)->run('k1', 'transfer', function (LedgerTx $tx) use ($a, $b) {
        $tx->debit($a, 10);
        $tx->credit($b, 10);
        throw new RuntimeException('boom');
    }))->toThrow(RuntimeException::class, 'boom');

    expect(wkCounts())->toBe([0, 0]);
});

it('refuses an unbalanced or non-positive leg set and writes nothing', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $kobo = wkKobo($ws);
    $legs = fn (int $d, int $c) => function (LedgerTx $tx) use ($a, $b, $d, $c) {
        $tx->debit($a, $d);
        $tx->credit($b, $c);

        return [];
    };

    expect(fn () => $kobo->run('u', 'x', $legs(10, 9)))->toThrow(KoboException::class, 'balance');
    expect(fn () => $kobo->run('z', 'x', $legs(0, 0)))->toThrow(KoboException::class, 'positive');
    expect(fn () => $kobo->run('n', 'x', $legs(-5, -5)))->toThrow(KoboException::class, 'positive');

    expect(wkCounts())->toBe([0, 0]);
});

it('commits a split with several legs as one posting', function () {
    $ws = LedgerSeed::workspace();
    $hold = LedgerSeed::account($ws, 'h', 'hold');
    [$s, $c, $f] = [LedgerSeed::account($ws, 's'), LedgerSeed::account($ws, 'c'), LedgerSeed::account($ws, 'f', 'platform_fee')];

    wkKobo($ws)->run('split', 'capture', function (LedgerTx $tx) use ($hold, $s, $c, $f) {
        $tx->debit($hold, 15500);
        $tx->credit($s, 14775);
        $tx->credit($c, 500);
        $tx->credit($f, 225);

        return ['legs' => 3];
    });
    expect(wkCounts())->toBe([1, 4]);
});

it('falls back to the stored result when it loses a unique-violation race on the key', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    config()->set('database.connections.rival', config('database.connections.pgsql'));

    $result = wkKobo($ws)->run('race', 'transfer', function (LedgerTx $tx) use ($ws, $a, $b) {
        // A rival process commits the same key while this callback is still running.
        DB::connection('rival')->table('kobo_postings')->insert([
            'workspace_id' => $ws, 'idempotency_key' => 'race', 'operation' => 'transfer',
            'result' => json_encode(['moved_minor' => 99]),
        ]);
        $tx->debit($a, 10);
        $tx->credit($b, 10);

        return ['moved_minor' => 10];
    });

    expect($result)->toBe(['moved_minor' => 99]);
    expect(wkCounts())->toBe([1, 0]);
});

it('locks the deal row, then the hold row, before it looks up the key', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $deal = LedgerSeed::deal($ws, LedgerSeed::draft($ws));

    $queries = [];
    DB::listen(function ($q) use (&$queries) {
        $queries[] = $q->sql;
    });
    wkKobo($ws)->run('k1', 'transfer', wkTransfer($a, $b, 5), $deal);

    $dealLock = array_key_first(array_filter($queries, fn ($q) => str_contains($q, 'escrow_deals') && str_contains($q, 'for update')));
    $holdLock = array_key_first(array_filter($queries, fn ($q) => str_contains($q, 'kobo_holds') && str_contains($q, 'for update')));
    $keyRead = array_key_first(array_filter($queries, fn ($q) => str_contains($q, 'from "kobo_postings"')));
    expect($dealLock)->not->toBeNull()->and($holdLock)->not->toBeNull();
    expect($dealLock)->toBeLessThan($holdLock);
    expect($holdLock)->toBeLessThan($keyRead);
});

it('refuses a deal id from another workspace', function () {
    $w1 = LedgerSeed::workspace();
    $w2 = LedgerSeed::workspace();
    $deal = LedgerSeed::deal($w2, LedgerSeed::draft($w2));
    expect(fn () => wkKobo($w1)->run('k', 'x', fn () => [], $deal))->toThrow(KoboException::class, 'deal');
});
