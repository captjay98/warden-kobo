<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Tests\Support\WindowDeals;

// deal-deadlines D1.4 (DL-R1.5, R3.5, R4.1 to R4.4, R5.1)

uses(DatabaseMigrations::class);

function wkDeadline(int $id): ?CarbonImmutable
{
    $v = DB::table('escrow_deals')->where('id', $id)->value('deadline_at');

    return $v === null ? null : CarbonImmutable::parse($v);
}

it('each of the five deadlines is set from the deal own window, whatever config says later', function () {
    $t = WindowDeals::make(['dispatch' => 30, 'transit' => 100]);
    config(['warden-kobo.deadlines.pickup' => 3, 'warden-kobo.deadlines.return' => 5, 'warden-kobo.deadlines.collection' => 7, 'warden-kobo.deadlines.transit' => 9, 'warden-kobo.deadlines.dispatch' => 1]);
    $start = CarbonImmutable::parse('2026-11-15T12:00:00Z');
    expect(wkDeadline($t['id'])->equalTo($start->addHours(30)))->toBeTrue();
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    expect(wkDeadline($t['id'])->equalTo($start->addHours(100)))->toBeTrue();
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $t['escrow']->apply($t['id'], EscrowEvent::RejectParcel, 'carrier', 'r');
    expect(wkDeadline($t['id'])->equalTo($start->addHours(72)))->toBeTrue();
    $t['escrow']->apply($t['id'], EscrowEvent::ReturnLogged, 'origin', 'l');
    expect(wkDeadline($t['id'])->equalTo($start->addHours(48)))->toBeTrue();
});

it('the pickup deadline is sms_delivered_at plus the deal pickup window', function () {
    $t = WindowDeals::make(['transit' => 40]);
    config(['warden-kobo.deadlines.pickup' => 2]);
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $t['base']->advanceSeconds(61);
    WindowDeals::sweep($t);
    $row = DB::table('escrow_deals')->where('id', $t['id'])->first();
    expect($row->deadline_kind)->toBe('pickup')
        ->and(CarbonImmutable::parse($row->deadline_at)->equalTo(CarbonImmutable::parse($row->sms_delivered_at)->addHours(48)))->toBeTrue();
});

it('a legacy deal follows config exactly as today', function () {
    $t = WindowDeals::make([], ['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500, 'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c']]);
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    config(['warden-kobo.deadlines.transit' => 10]);
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a'); // arrived has no deadline
    $t['escrow']->apply($t['id'], EscrowEvent::RejectParcel, 'carrier', 'r');
    config(['warden-kobo.deadlines.return' => 11]);
    expect(wkDeadline($t['id'])->equalTo(CarbonImmutable::parse('2026-11-15T12:00:00Z')->addHours(72)))->toBeTrue(); // set when entered, before the change
    $u = WindowDeals::make([], ['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500, 'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c']]);
    $u['escrow']->apply($u['id'], EscrowEvent::Dispatch, 'seller', 'd');
    expect(wkDeadline($u['id'])->equalTo(CarbonImmutable::parse('2026-11-15T12:00:00Z')->addHours(10)))->toBeTrue();
});

it('the TransitionTable has 18 rows (row 18 is the reject with no return leg)', function () {
    expect(TransitionTable::rows())->toHaveCount(18);
});

it('no now() or Carbon::now() in the changed files', function () {
    foreach (['src/Escrow/DealWindows.php', 'src/Escrow/DeadlineRules.php', 'src/Escrow/Deal.php', 'src/Escrow/Escrow.php', 'src/Escrow/SimulatedSmsGateway.php'] as $f) {
        expect(preg_match('/(?<![A-Za-z>])now\(|Carbon(Immutable)?::now\(/', file_get_contents(dirname(__DIR__, 2).'/'.$f)))->toBe(0);
    }
});
