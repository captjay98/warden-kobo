<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerInvariants;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;

// 5.3 (apply steps 1-7), 5.4 (deadline rules), 5.5 (blocked payment). R6.1, R6.6-R6.9, R11.8.

uses(DatabaseMigrations::class);

/** @return array{ws:int, clock:FakeClock, deal:\WardenKobo\Escrow\Deal, resolver:ArrayPayoutAccountResolver, escrow:Escrow} */
function wkApplyDeal(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft([
        'total_minor' => 15_500_000,
        'item' => ['amount_minor' => 15_000_000],
        'carrier_fee_minor' => 500_000,
        'return_fee_minor' => 500_000,
        'platform_fee_minor' => 225_000,
        'parties' => ['seller' => 'party:seller', 'carrier' => 'party:carrier', 'approver' => 'party:buyer'],
        'payout_accounts' => ['seller' => 'fp-seller', 'carrier' => 'fp-carrier'],
    ], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-seller', "{$deal->id}|carrier" => 'fp-carrier']);

    return ['ws' => $ws, 'clock' => $clock, 'deal' => $deal, 'resolver' => $resolver, 'escrow' => new Escrow($ws, $clock, $resolver)];
}

function wkDealRow(int $id): object
{
    return DB::table('escrow_deals')->where('id', $id)->first();
}

function wkApplyWorld(): array
{
    return [DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count(), DB::table('escrow_events')->count()];
}

it('walks the release path, recording an event per step with from/to state', function () {
    $t = wkApplyDeal();
    $id = $t['deal']->id;

    $t['escrow']->apply($id, EscrowEvent::Dispatch, 'seller', 'd1');
    $t['escrow']->apply($id, EscrowEvent::Arrive, 'carrier', 'a1');
    $t['escrow']->apply($id, EscrowEvent::Release, 'carrier', 'r1');

    expect(wkDealRow($id)->state)->toBe('completed_released')->and((int) wkDealRow($id)->version)->toBe(3)
        ->and(DB::table('escrow_events')->where('deal_id', $id)->orderBy('id')->pluck('to_state')->all())
        ->toBe(['dispatched', 'arrived', 'completed_released'])
        ->and((int) DB::table('kobo_holds')->where('deal_id', $id)->value('remaining_minor'))->toBe(0)
        ->and(LedgerInvariants::violation($t['ws']))->toBeNull();
    $paid = fn (string $ref) => (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->where('a.ref', $ref)->where('e.direction', 'credit')->sum('e.amount_minor');
    expect($paid('party:seller'))->toBe(14_775_000)->and($paid('party:carrier'))->toBe(500_000)->and($paid('platform'))->toBe(225_000);
});

it('replays dispatch, arrive and release by key: the stored result, zero new rows', function () {
    $t = wkApplyDeal();
    $id = $t['deal']->id;
    foreach ([[EscrowEvent::Dispatch, 'seller', 'd1'], [EscrowEvent::Arrive, 'carrier', 'a1'], [EscrowEvent::Release, 'carrier', 'r1']] as [$e, $role, $key]) {
        $first = $t['escrow']->apply($id, $e, $role, $key);
        $world = wkApplyWorld();
        $again = $t['escrow']->apply($id, $e, $role, $key);
        expect($again)->toEqual($first)->and(wkApplyWorld())->toBe($world);
    }
});

it('refuses a role the table does not list, and an illegal pair, writing nothing', function () {
    $t = wkApplyDeal();
    $world = wkApplyWorld();

    expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Dispatch, 'buyer', 'k1'))->toThrow(UnauthorizedActorException::class);
    expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Release, 'carrier', 'k2'))->toThrow(IllegalTransitionException::class);
    expect(wkApplyWorld())->toBe($world)->and(wkDealRow($t['deal']->id)->state)->toBe('funded');
});

it('cancel refunds I + C to the payer and closes the hold', function () {
    $t = wkApplyDeal();

    $t['escrow']->apply($t['deal']->id, EscrowEvent::Cancel, 'buyer', 'c1');

    expect(wkDealRow($t['deal']->id)->state)->toBe('cancelled_refunded')
        ->and((int) DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->value('remaining_minor'))->toBe(0)
        ->and(wkDealRow($t['deal']->id)->deadline_at)->toBeNull();
});

it('sets the deadline per entered state from the Clock, with configurable durations', function () {
    $t = wkApplyDeal();
    $id = $t['deal']->id;
    $at = fn () => CarbonImmutable::parse(wkDealRow($id)->deadline_at);
    $kind = fn () => wkDealRow($id)->deadline_kind;

    expect($at()->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue()->and($kind())->toBe('dispatch');

    $t['clock']->advanceHours(2);
    $t['escrow']->apply($id, EscrowEvent::Dispatch, 'seller', 'd1');
    expect($at()->equalTo(CarbonImmutable::parse('2026-11-18T14:00:00Z')))->toBeTrue()->and($kind())->toBe('transit');

    $t['escrow']->apply($id, EscrowEvent::Arrive, 'carrier', 'a1');
    expect(wkDealRow($id)->deadline_at)->toBeNull(); // pickup clock starts when the SMS is delivered (6.4)

    $t['escrow']->apply($id, EscrowEvent::RejectParcel, 'carrier', 'x1');
    expect($kind())->toBe('return')->and($at()->equalTo(CarbonImmutable::parse('2026-11-15T14:00:00Z')->addHours(72)))->toBeTrue();

    config(['warden-kobo.deadlines.collection' => 5]);
    $t['escrow']->apply($id, EscrowEvent::ReturnLogged, 'origin', 'l1');
    expect($kind())->toBe('collection')->and($at()->equalTo(CarbonImmutable::parse('2026-11-15T14:00:00Z')->addHours(5)))->toBeTrue();

    $t['escrow']->apply($id, EscrowEvent::SellerContest, 'seller', 's1');
    expect(wkDealRow($id)->state)->toBe('disputed_pending_resolution')->and(wkDealRow($id)->deadline_at)->toBeNull();
});

it('blocked payment: a tamper rolls back, freezes the hold, moves to dispute, and the caller still gets the exception', function (array $path, EscrowEvent $event, string $role, string $tamper, string $check) {
    $t = wkApplyDeal();
    $id = $t['deal']->id;
    foreach ($path as $i => [$e, $r]) {
        $t['escrow']->apply($id, $e, $r, "path{$i}");
    }
    if ($tamper === 'account') {
        $t['resolver']->set((string) $id, 'seller', 'fp-swapped');
    } else {
        DB::statement("UPDATE warden_drafts SET payload = jsonb_set(payload, '{platform_fee_minor}', '1') WHERE id = ?", [$t['deal']->draftId]);
    }
    $entries = DB::table('kobo_entries')->count();
    $remaining = (int) DB::table('kobo_holds')->where('deal_id', $id)->value('remaining_minor');

    expect(fn () => $t['escrow']->apply($id, $event, $role, 'go'))->toThrow(WardenTamperException::class);

    $row = wkDealRow($id);
    $hold = DB::table('kobo_holds')->where('deal_id', $id)->first();
    expect(DB::table('kobo_entries')->count())->toBe($entries)
        ->and($row->state)->toBe('disputed_pending_resolution')->and($row->deadline_at)->toBeNull()
        ->and((int) $hold->frozen_minor)->toBe($remaining)
        ->and(json_decode((string) DB::table('escrow_events')->where('deal_id', $id)->where('event', 'payment_blocked')->value('meta'), true)['check'])->toBe($check);

    $world = wkApplyWorld();
    expect(fn () => $t['escrow']->apply($id, $event, $role, 'go'))->toThrow(IllegalTransitionException::class);
    expect(wkApplyWorld())->toBe($world);
})->with([
    'account swap before release' => [[[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']], EscrowEvent::Release, 'carrier', 'account', 'payout_account'],
    'payload change in dispatched' => [[[EscrowEvent::Dispatch, 'seller']], EscrowEvent::TransitExpired, 'system', 'payload', 'payload'],
    'payload change in rejected_in_return_transit' => [[[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier']], EscrowEvent::ReturnExpired, 'system', 'payload', 'payload'],
    'payload change in return_at_origin' => [[[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier'], [EscrowEvent::ReturnLogged, 'origin']], EscrowEvent::CollectionExpired, 'system', 'payload', 'payload'],
    'payload change before cancel' => [[], EscrowEvent::Cancel, 'buyer', 'payload', 'payload'],
]);

it('DealEvents lists the history and the blocked evidence', function () {
    $t = wkApplyDeal();
    $t['escrow']->apply($t['deal']->id, EscrowEvent::Dispatch, 'seller', 'd1');
    $t['escrow']->apply($t['deal']->id, EscrowEvent::Arrive, 'carrier', 'a1');
    $t['resolver']->set((string) $t['deal']->id, 'seller', 'fp-x');
    try {
        $t['escrow']->apply($t['deal']->id, EscrowEvent::Release, 'carrier', 'r1');
    } catch (WardenTamperException) {
    }

    $events = \WardenKobo\Queries\DealEvents::forDeal($t['ws'], $t['deal']->id);
    expect(array_column($events, 'event'))->toBe(['dispatch', 'arrive', 'payment_blocked'])
        ->and(\WardenKobo\Queries\DealEvents::blocked($t['ws'], $t['deal']->id)['check'])->toBe('payout_account')
        ->and(\WardenKobo\Queries\DealEvents::forDeal(LedgerSeed::workspace(), $t['deal']->id))->toBe([]);
});
