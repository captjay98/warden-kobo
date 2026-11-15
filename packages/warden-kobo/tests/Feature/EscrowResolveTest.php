<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\UnconfirmedPayoutAccountException;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Processor\SandboxProcessor;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 5.6 integration (R8.1-R8.6, design 5.3, 6.4). Red first: Escrow::apply (5.3) and the resolve path do not exist yet.
// Assumed API: new Escrow($ws, $clock, $payoutResolver); apply($dealId, EscrowEvent, $actorRole, $key, array $input = []).
// Assumption: the buyer's refund is credited to the party account whose ref is the charge's payer reference ($charge->reference).

uses(DatabaseMigrations::class);

/** @return array{ws:int, clock:FakeClock, deal:\WardenKobo\Escrow\Deal, resolver:ArrayPayoutAccountResolver, escrow:Escrow, payer:string} */
function wkDisputedDeal(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock, new SandboxProcessor());
    $draft = $warden->draft([
        'total_minor' => 15_500_000,
        'payout_accounts' => ['seller' => 'fp-seller-1', 'carrier' => 'fp-carrier-1'],
    ], 'proposer:1');
    $deal = $warden->approve($draft, $draft->payloadHash, 'approver:1');
    $payer = (new SandboxProcessor())->charge(\WardenKobo\Money\Money::kobo(15_500_000), "ws{$ws}:draft{$draft->id}")->reference;

    (new Kobo($ws, $clock))->freeze($deal->id, 15_500_000, "freeze:{$deal->id}");
    DB::table('escrow_deals')->where('id', $deal->id)->update(['state' => DealState::DisputedPendingResolution->value, 'deadline_at' => null, 'deadline_kind' => null]);

    $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-seller-1', "{$deal->id}|carrier" => 'fp-carrier-1']);

    return ['ws' => $ws, 'clock' => $clock, 'deal' => $deal, 'resolver' => $resolver, 'escrow' => new Escrow($ws, $clock, $resolver), 'payer' => $payer];
}

function wkAlloc(array $over = []): array
{
    return array_replace(['buyer' => 0, 'seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000, 'confirm_new_account' => []], $over);
}

function wkResolveCounts(): array
{
    return ['postings' => DB::table('kobo_postings')->count(), 'entries' => DB::table('kobo_entries')->count(), 'events' => DB::table('escrow_events')->count()];
}

it('resolves an exact-sum allocation, closes the hold and records the resolve event', function () {
    $t = wkDisputedDeal();

    $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc());

    $hold = DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->first();
    expect((int) $hold->remaining_minor)->toBe(0)->and($hold->status)->toBe('closed')
        ->and(DB::table('escrow_deals')->where('id', $t['deal']->id)->value('state'))->toBe('resolved');
});

it('refuses an allocation 1 kobo off on the resolve path and changes nothing', function (int $delta) {
    $t = wkDisputedDeal();
    $before = wkResolveCounts();

    expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc(['seller' => 14_775_000 + $delta])))
        ->toThrow(AllocationMismatchException::class);

    expect(wkResolveCounts())->toBe($before)
        ->and(DB::table('escrow_deals')->where('id', $t['deal']->id)->value('state'))->toBe('disputed_pending_resolution');
})->with([[1], [-1]]);

it('refunds the buyer share to the account that paid, not a live account', function () {
    $t = wkDisputedDeal();

    $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc(['buyer' => 15_500_000, 'seller' => 0, 'carrier' => 0, 'platform' => 0]));

    $credited = (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
        ->where('a.kind', 'party')->where('a.ref', $t['payer'])->where('e.direction', 'credit')->sum('e.amount_minor');
    expect($credited)->toBe(15_500_000);
});

it('refuses a payee whose account changed without confirmation, with zero rows', function () {
    $t = wkDisputedDeal();
    $t['resolver']->set((string) $t['deal']->id, 'seller', 'fp-seller-2');
    $before = wkResolveCounts();

    expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc()))
        ->toThrow(UnconfirmedPayoutAccountException::class);

    expect(wkResolveCounts())->toBe($before);
});

it('pays a changed account once confirmed and writes old/new fingerprints and confirmations to the resolve event', function () {
    $t = wkDisputedDeal();
    $t['resolver']->set((string) $t['deal']->id, 'seller', 'fp-seller-2');

    $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc(['confirm_new_account' => ['seller']]));

    $event = DB::table('escrow_events')->where('deal_id', $t['deal']->id)->where('event', 'resolve')->first();
    $meta = json_decode((string) $event->meta, true);
    expect($meta['confirmed'])->toBe(['seller'])
        ->and($meta['accounts']['seller'])->toEqual(['old' => 'fp-seller-1', 'new' => 'fp-seller-2'])
        ->and(array_key_exists('carrier', $meta['accounts']))->toBeFalse()
        ->and((int) DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->value('remaining_minor'))->toBe(0);
});

it('ignores a payload hash mismatch on resolve and records it as evidence', function () {
    $t = wkDisputedDeal();
    DB::table('warden_drafts')->where('id', $t['deal']->draftId)->update(['payload' => '{"total_minor":15500000,"tampered":true}']);

    $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", wkAlloc());

    $meta = json_decode((string) DB::table('escrow_events')->where('deal_id', $t['deal']->id)->where('event', 'resolve')->value('meta'), true);
    expect($meta)->toHaveKey('payload_hash_mismatch')
        ->and((int) DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->value('remaining_minor'))->toBe(0);
});
