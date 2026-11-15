<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Kobo\KoboException;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

/** @return array{0: Kobo, 1: int, 2: int} kobo, workspace, deal */
function wkHoldDeal(int $held = 15_500_000): array
{
    $ws = LedgerSeed::workspace();
    $deal = LedgerSeed::deal($ws, LedgerSeed::draft($ws));
    $kobo = new Kobo($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    if ($held > 0) {
        $kobo->placeHold($deal, $held, 'fund:c1');
    }

    return [$kobo, $ws, $deal];
}

function wkBalance(int $ws, string $kind, string $ref): int
{
    $id = DB::table('kobo_accounts')->where(['workspace_id' => $ws, 'kind' => $kind, 'ref' => $ref])->value('id');
    if ($id === null) {
        return 0;
    }
    $sum = fn (string $dir) => (int) DB::table('kobo_entries')->where('account_id', $id)->where('direction', $dir)->sum('amount_minor');

    return $sum('credit') - $sum('debit');
}

it('places a hold: clearing debited, hold credited, snapshot shows it', function () {
    [$kobo, $ws, $deal] = wkHoldDeal();

    expect($kobo->snapshot($deal))->toBe(['placed' => 15_500_000, 'remaining' => 15_500_000, 'available' => 15_500_000, 'frozen' => 0]);
    expect(wkBalance($ws, 'hold', "hold:{$deal}"))->toBe(15_500_000);
    expect(wkBalance($ws, 'processor_clearing', 'clearing'))->toBe(-15_500_000);
});

it('replays placeHold by key and refuses a second hold or a non-positive amount', function () {
    [$kobo, , $deal] = wkHoldDeal();
    $before = DB::table('kobo_entries')->count();

    expect($kobo->placeHold($deal, 15_500_000, 'fund:c1'))->toBe(['placed_minor' => 15_500_000]);
    expect(DB::table('kobo_entries')->count())->toBe($before);
    expect(fn () => $kobo->placeHold($deal, 1, 'fund:other'))->toThrow(KoboException::class, 'already has a hold');
    expect(fn () => wkHoldDeal(0)[0]->placeHold(1, 0, 'z'))->toThrow(KoboException::class);
});

it('captures the reference split in one posting and closes the hold', function () {
    [$kobo, $ws, $deal] = wkHoldDeal();

    $kobo->capture($deal, [
        ['kind' => 'party', 'ref' => 'seller', 'amount_minor' => 14_775_000],
        ['kind' => 'party', 'ref' => 'carrier', 'amount_minor' => 500_000],
        ['kind' => 'platform_fee', 'ref' => 'fee', 'amount_minor' => 225_000],
    ], 'release:1');

    expect(wkBalance($ws, 'party', 'seller'))->toBe(14_775_000);
    expect(wkBalance($ws, 'party', 'carrier'))->toBe(500_000);
    expect(wkBalance($ws, 'platform_fee', 'fee'))->toBe(225_000);
    expect(wkBalance($ws, 'hold', "hold:{$deal}"))->toBe(0);
    expect($kobo->snapshot($deal)['remaining'])->toBe(0);
    expect(DB::table('kobo_holds')->value('status'))->toBe('closed');
    expect(DB::table('kobo_postings')->where('operation', 'capture')->count())->toBe(1);
});

it('leaves zero rows when the last leg of a split fails (all legs or none)', function () {
    [$kobo, , $deal] = wkHoldDeal(1000);
    $counts = fn () => [DB::table('kobo_postings')->count(), DB::table('kobo_entries')->count(), DB::table('kobo_accounts')->count()];
    $before = $counts();

    expect(fn () => $kobo->capture($deal, [
        ['kind' => 'party', 'ref' => 'a', 'amount_minor' => 400],
        ['kind' => 'party', 'ref' => 'b', 'amount_minor' => 400],
        ['kind' => 'party', 'ref' => 'c', 'amount_minor' => 0],
    ], 'bad:zero'))->toThrow(KoboException::class);
    expect(fn () => $kobo->capture($deal, [
        ['kind' => 'party', 'ref' => 'a', 'amount_minor' => 600],
        ['kind' => 'party', 'ref' => 'b', 'amount_minor' => 600],
    ], 'bad:over'))->toThrow(KoboException::class, 'exceeds');
    expect(fn () => $kobo->capture($deal, [['kind' => 'hold', 'ref' => 'x', 'amount_minor' => 1]], 'bad:kind'))->toThrow(KoboException::class);

    expect($counts())->toBe($before);
    expect($kobo->snapshot($deal)['remaining'])->toBe(1000);
});

it('refunds to the buyer party and refuses more than is held', function () {
    [$kobo, $ws, $deal] = wkHoldDeal(1000);

    $kobo->refund($deal, 300, 'buyer', 'refund:1');
    expect(wkBalance($ws, 'party', 'buyer'))->toBe(300);
    expect($kobo->snapshot($deal))->toBe(['placed' => 1000, 'remaining' => 700, 'available' => 700, 'frozen' => 0]);
    expect(fn () => $kobo->refund($deal, 701, 'buyer', 'refund:2'))->toThrow(KoboException::class);
    expect($kobo->refund($deal, 300, 'buyer', 'refund:1'))->toBe(['refunded_minor' => 300]);
    expect(wkBalance($ws, 'party', 'buyer'))->toBe(300);
});

it('freezes part of the hold: ordinary draws use only available, FromFrozen may use the rest', function () {
    [$kobo, $ws, $deal] = wkHoldDeal(1000);

    $kobo->freeze($deal, 400, 'freeze:1');
    expect($kobo->snapshot($deal))->toBe(['placed' => 1000, 'remaining' => 1000, 'available' => 600, 'frozen' => 400]);
    expect(DB::table('kobo_entries')->count())->toBe(2); // freeze writes no entries

    expect(fn () => $kobo->refund($deal, 601, 'buyer', 'r:1'))->toThrow(KoboException::class, 'exceeds');
    expect(fn () => $kobo->capture($deal, [['kind' => 'party', 'ref' => 's', 'amount_minor' => 601]], 'c:1'))->toThrow(KoboException::class);

    $kobo->refund($deal, 600, 'buyer', 'r:2');
    expect($kobo->snapshot($deal))->toBe(['placed' => 1000, 'remaining' => 400, 'available' => 0, 'frozen' => 400]);

    $kobo->capture($deal, [['kind' => 'party', 'ref' => 'carrier', 'amount_minor' => 150]], 'c:2', fromFrozen: true);
    expect($kobo->snapshot($deal))->toBe(['placed' => 1000, 'remaining' => 250, 'available' => 0, 'frozen' => 250]);
    expect(wkBalance($ws, 'party', 'carrier'))->toBe(150);
});

it('refuses a freeze above the remaining hold and releases the freeze', function () {
    [$kobo, , $deal] = wkHoldDeal(1000);

    expect(fn () => $kobo->freeze($deal, 1001, 'f:big'))->toThrow(KoboException::class);
    expect(fn () => $kobo->freeze($deal, 0, 'f:zero'))->toThrow(KoboException::class);
    $kobo->freeze($deal, 1000, 'f:all');
    expect($kobo->snapshot($deal)['available'])->toBe(0);

    expect($kobo->releaseFrozen($deal, 'rf:1'))->toBe(['released_frozen_minor' => 1000]);
    expect($kobo->snapshot($deal))->toBe(['placed' => 1000, 'remaining' => 1000, 'available' => 1000, 'frozen' => 0]);
});

it('refuses operations on a deal with no hold or a closed hold', function () {
    [$kobo, , $deal] = wkHoldDeal(0);
    expect(fn () => $kobo->snapshot($deal))->toThrow(KoboException::class, 'no hold');
    expect(fn () => $kobo->refund($deal, 1, 'b', 'r'))->toThrow(KoboException::class, 'no hold');

    $kobo->placeHold($deal, 50, 'fund:x');
    $kobo->refund($deal, 50, 'b', 'r:all');
    expect(fn () => $kobo->refund($deal, 1, 'b', 'r:again'))->toThrow(KoboException::class, 'closed');
});
