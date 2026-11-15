<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerInvariants;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// 6.5 (R5.7, R9.2, R9.3, design 7).

uses(DatabaseMigrations::class);

/** @return array{w:Workspace, base:FakeClock, id:int, escrow:Escrow, resolver:ArrayPayoutAccountResolver, sweeper:DeadlineSweeper} */
function wkSweepDeal(?FakeClock $base = null, ?Workspace $w = null): array
{
    $w ??= Workspace::create(['name' => 'w'.random_int(1, 1_000_000)]);
    $base ??= new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $clock = $w->clock($base);
    $warden = new Warden($w->id, $clock);
    $draft = $warden->draft([
        'total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500,
        'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c'],
    ], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-s', "{$deal->id}|carrier" => 'fp-c']);

    return ['w' => $w, 'base' => $base, 'id' => $deal->id, 'escrow' => new Escrow($w->id, $clock, $resolver), 'resolver' => $resolver, 'sweeper' => new DeadlineSweeper($base, $resolver)];
}

function wkState(int $id): string
{
    return (string) DB::table('escrow_deals')->where('id', $id)->value('state');
}

function wkSweepWorld(): array
{
    return [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count(), DB::table('escrow_deals')->pluck('state', 'id')->all(), DB::table('sms_messages')->count()];
}

it('does nothing before a deadline and applies the system event the moment it is due', function () {
    $t = wkSweepDeal();

    $t['base']->advanceSeconds(24 * 3600 - 1);
    $t['sweeper']->sweep();
    expect(wkState($t['id']))->toBe('funded');

    $t['base']->advanceSeconds(1);
    $t['sweeper']->sweep();
    expect(wkState($t['id']))->toBe('expired_refunded')
        ->and((int) DB::table('kobo_holds')->where('deal_id', $t['id'])->value('remaining_minor'))->toBe(0)
        ->and(DB::table('escrow_events')->where('deal_id', $t['id'])->where('idempotency_key', 'like', 'sweep:%')->count())->toBe(1);
});

it('walks every deadline kind: transit, pickup (after SMS), return and collection', function () {
    $t = wkSweepDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    $t['base']->advanceHours(72);
    $t['sweeper']->sweep();
    expect(wkState($t['id']))->toBe('disputed_pending_resolution');

    $u = wkSweepDeal();
    $u['escrow']->apply($u['id'], EscrowEvent::Dispatch, 'seller', 'd');
    $u['escrow']->apply($u['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $u['sweeper']->sweep(); // too early for SMS: no deadline yet
    expect(wkState($u['id']))->toBe('arrived');
    $u['base']->advanceSeconds(61);
    $u['sweeper']->sweep(); // delivers the SMS, starts the 48h clock
    expect(wkState($u['id']))->toBe('arrived')->and(DB::table('escrow_deals')->where('id', $u['id'])->value('deadline_kind'))->toBe('pickup');
    $u['base']->advanceHours(48);
    $u['sweeper']->sweep();
    expect(wkState($u['id']))->toBe('completed_auto_released');

    $v = wkSweepDeal();
    foreach ([[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier']] as $i => [$e, $r]) {
        $v['escrow']->apply($v['id'], $e, $r, "s{$i}");
    }
    $v['base']->advanceHours(72);
    $v['sweeper']->sweep();
    expect(wkState($v['id']))->toBe('completed_not_returned');

    $x = wkSweepDeal();
    foreach ([[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier'], [EscrowEvent::ReturnLogged, 'origin']] as $i => [$e, $r]) {
        $x['escrow']->apply($x['id'], $e, $r, "s{$i}");
    }
    $x['base']->advanceHours(48);
    $x['sweeper']->sweep();
    expect(wkState($x['id']))->toBe('completed_returned_refunded');
});

it('is idempotent: sweeping again and again changes nothing', function () {
    $t = wkSweepDeal();
    $t['base']->advanceHours(30);
    $t['sweeper']->sweep();
    $after = wkSweepWorld();

    for ($i = 0; $i < 4; $i++) {
        $t['sweeper']->sweep();
    }

    expect(wkSweepWorld())->toEqual($after)->and(LedgerInvariants::violation($t['w']->id))->toBeNull();
});

it('uses each workspace\'s own clock', function () {
    $base = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $a = wkSweepDeal($base);
    $b = wkSweepDeal($base);
    $a['w']->advance(24);

    $a['sweeper']->sweep();

    expect(wkState($a['id']))->toBe('expired_refunded')->and(wkState($b['id']))->toBe('funded');
});

it('expires an unapproved draft to cancelled with an event, once', function () {
    $w = Workspace::create(['name' => 'w']);
    $base = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $draft = (new Warden($w->id, $w->clock($base)))->draft(['total_minor' => 100], 'p');
    $sweeper = new DeadlineSweeper($base);

    $base->advanceHours(23);
    $sweeper->sweep();
    expect(DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at'))->toBeNull();

    $base->advanceHours(1);
    $sweeper->sweep();
    $sweeper->sweep();
    expect(DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at'))->not->toBeNull()
        ->and(DB::table('escrow_events')->where('draft_id', $draft->id)->where('event', 'draft_expired')->count())->toBe(1);
});

it('never retries a blocked payout: a tampered account lands in dispute once and stays', function () {
    $t = wkSweepDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $t['base']->advanceSeconds(61);
    $t['sweeper']->sweep();
    $t['resolver']->set((string) $t['id'], 'seller', 'fp-swapped');
    $t['base']->advanceHours(48);

    $t['sweeper']->sweep();
    $after = wkSweepWorld();

    expect(wkState($t['id']))->toBe('disputed_pending_resolution')
        ->and((int) DB::table('kobo_holds')->where('deal_id', $t['id'])->value('frozen_minor'))->toBe(1_550_000 - 0);
    for ($i = 0; $i < 3; $i++) {
        $t['base']->advanceHours(100);
        $t['sweeper']->sweep();
    }
    expect(wkSweepWorld())->toEqual($after);
});

it('is exposed as the warden:sweep command', function () {
    $this->artisan('warden:sweep')->assertSuccessful();
});
