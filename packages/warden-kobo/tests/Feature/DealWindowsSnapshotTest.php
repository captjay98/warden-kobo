<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Tests\Support\WindowDeals;
use WardenKobo\Warden\PayloadHashMismatchException;
use WardenKobo\Warden\Warden;

// deal-deadlines D1.3 (DL-R1.3, R1.4, R5.1)

uses(DatabaseMigrations::class);

it('approve stores the payload windows on the deal in the same transaction as the hold', function () {
    $t = WindowDeals::make(['dispatch' => 36, 'transit' => 100]);
    $row = DB::table('escrow_deals')->where('id', $t['id'])->first();
    expect(json_decode($row->windows_hours, true))->toEqualCanonicalizing(['collection' => 48, 'dispatch' => 36, 'pickup' => 48, 'return' => 72, 'transit' => 100])
        ->and(DB::table('kobo_holds')->where('deal_id', $t['id'])->count())->toBe(1)
        ->and(Deal::find($t['w']->id, $t['id'])->windows->hours('transit'))->toBe(100);
});

it('the dispatch deadline is the approval time plus the deal dispatch window', function () {
    $t = WindowDeals::make(['dispatch' => 36]);
    $deal = Deal::find($t['w']->id, $t['id']);
    expect($deal->deadlineAt->equalTo(CarbonImmutable::parse('2026-11-15T12:00:00Z')->addHours(36)))->toBeTrue();
});

it('an UPDATE of windows_hours is refused by the database', function () {
    $t = WindowDeals::make();
    expect(fn () => DB::table('escrow_deals')->where('id', $t['id'])->update(['windows_hours' => json_encode(['collection' => 48, 'dispatch' => 24, 'pickup' => 48, 'return' => 72, 'transit' => 168])]))->toThrow(QueryException::class);
    expect(fn () => DB::table('escrow_deals')->where('id', $t['id'])->update(['windows_hours' => null]))->toThrow(QueryException::class);
    expect(fn () => DB::table('escrow_deals')->where('id', $t['id'])->update(['version' => 5]))->not->toThrow(QueryException::class);
});

it('a version 1 payload leaves windows_hours null', function () {
    $t = WindowDeals::make([], ['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500, 'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c']]);
    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('windows_hours'))->toBeNull()
        ->and(Deal::find($t['w']->id, $t['id'])->windows)->toBeNull();
});

it('a refused approval writes no deal, no hold and no windows', function () {
    $t = WindowDeals::make();
    $w = \WardenKobo\Workspace\Workspace::create(['name' => 'x']);
    $warden = new Warden($w->id, $w->clock(new \WardenKobo\Clock\FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))));
    $draft = $warden->draft(Warden::previewPayload(WindowDeals::input(['transit' => 90])), 'p');
    $deals = DB::table('escrow_deals')->count();
    $holds = DB::table('kobo_holds')->count();
    expect(fn () => $warden->approve($draft, str_repeat('0', 64), 'a'))->toThrow(PayloadHashMismatchException::class);
    expect(DB::table('escrow_deals')->count())->toBe($deals)->and(DB::table('kobo_holds')->count())->toBe($holds);
});
