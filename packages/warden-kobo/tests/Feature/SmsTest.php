<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 6.4 (R6.2, R16.4, design 6.6).

uses(DatabaseMigrations::class);

/** @return array{ws:int, clock:FakeClock, id:int, escrow:Escrow, sms:SimulatedSmsGateway} */
function wkSmsDeal(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $escrow = new Escrow($ws, $clock, new ArrayPayoutAccountResolver());
    $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
    $clock->advanceHours(1);

    return ['ws' => $ws, 'clock' => $clock, 'id' => $deal->id, 'escrow' => $escrow, 'sms' => new SimulatedSmsGateway($ws, $clock)];
}

function wkDeal(int $id): object
{
    return DB::table('escrow_deals')->where('id', $id)->first();
}

it('queues the arrival SMS to the buyer, with no code in it, and starts no pickup clock yet', function () {
    $t = wkSmsDeal();

    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');

    $msg = DB::table('sms_messages')->where('deal_id', $t['id'])->get();
    expect($msg)->toHaveCount(1)
        ->and($msg[0]->to_role)->toBe('buyer')
        ->and($msg[0]->body)->toBe('Your parcel arrived. Open your link to see your release and reject codes.')
        ->and($msg[0]->body)->not->toMatch('/\d{4}/')
        ->and($msg[0]->delivered_at)->toBeNull()
        ->and(CarbonImmutable::parse(wkDeal($t['id'])->sms_queued_at)->equalTo($t['clock']->now()))->toBeTrue()
        ->and(wkDeal($t['id'])->deadline_at)->toBeNull();

    // replaying the arrive event queues nothing more
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    expect(DB::table('sms_messages')->count())->toBe(1);
});

it('delivery on opening the drawer inside 60 seconds is at the opening time and starts the 48h pickup clock', function () {
    $t = wkSmsDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $t['clock']->advanceSeconds(10);

    $t['sms']->open($t['id']);

    $d = wkDeal($t['id']);
    expect(CarbonImmutable::parse($d->sms_delivered_at)->equalTo($t['clock']->now()))->toBeTrue()
        ->and($d->deadline_kind)->toBe('pickup')
        ->and(CarbonImmutable::parse($d->deadline_at)->equalTo($t['clock']->now()->addHours(48)))->toBeTrue();
});

it('opening the drawer late records queued_at + 60s, not the opening time', function () {
    $t = wkSmsDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $queued = $t['clock']->now();
    $t['clock']->advanceHours(5);

    $t['sms']->open($t['id']);

    expect(CarbonImmutable::parse(wkDeal($t['id'])->sms_delivered_at)->equalTo($queued->addSeconds(60)))->toBeTrue()
        ->and(CarbonImmutable::parse(wkDeal($t['id'])->deadline_at)->equalTo($queued->addSeconds(60)->addHours(48)))->toBeTrue();
});

it('the sweeper delivers only messages 60s old, at queued_at + 60s, once', function () {
    $t = wkSmsDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $queued = $t['clock']->now();

    $t['clock']->advanceSeconds(59);
    expect($t['sms']->deliverDue())->toBe(0)->and(wkDeal($t['id'])->sms_delivered_at)->toBeNull();

    $t['clock']->advanceHours(2);
    expect($t['sms']->deliverDue())->toBe(1);
    expect(CarbonImmutable::parse(wkDeal($t['id'])->sms_delivered_at)->equalTo($queued->addSeconds(60)))->toBeTrue();

    $before = (array) wkDeal($t['id']);
    expect($t['sms']->deliverDue())->toBe(0)->and((array) wkDeal($t['id']))->toEqual($before);
    $t['sms']->open($t['id']);
    expect((array) wkDeal($t['id']))->toEqual($before);
});

it('delivering after the deal left arrived leaves the deadline alone', function () {
    $t = wkSmsDeal();
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
    $t['escrow']->apply($t['id'], EscrowEvent::Dispute, 'buyer', 'x');

    $t['clock']->advanceHours(1);
    $t['sms']->deliverDue();

    expect(wkDeal($t['id'])->deadline_at)->toBeNull()->and(DB::table('sms_messages')->whereNotNull('delivered_at')->count())->toBe(1);
});
