<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use App\Livewire\OriginReturn;
use App\Livewire\ParcelArrived;
use App\Livewire\ResolverPanel;
use App\Livewire\SellerCollection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 10.7 (R6, R8): the return to origin, the vendor's collection or contest, the dispute and the resolver's split.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkState(): string
{
    return (string) DB::table('escrow_deals')->value('state');
}

function wkPaid(string $refLike): int
{
    return (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
        ->where('a.ref', 'like', $refLike)->where('e.direction', 'credit')->sum('e.amount_minor');
}

function wkRejected($judge): array
{
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier']]);

    return $d;
}

it('the origin park logs the parcel back', function () {
    $judge = Judge::make();
    $d = wkRejected($judge);

    Livewire::actingAs($judge)->test(OriginReturn::class, ['ref' => $d['draft']->ref])->assertSee('Jibowu')->call('logReturn')->assertSee('Back at the park');

    expect(wkState())->toBe('return_at_origin');
});

it('the vendor confirms collection: driver ₦5,000 return fee, buyer ₦145,000', function () {
    $judge = Judge::make();
    $d = wkRejected($judge);
    Deals::walk($d['deal'], [[EscrowEvent::ReturnLogged, 'origin']]);

    Livewire::actingAs($judge)->test(SellerCollection::class, ['ref' => $d['draft']->ref])
        ->assertSeeText('You receive nothing; the parcel is on its way back to you')->call('confirm')->assertSee('Collected');

    expect(wkState())->toBe('completed_returned_refunded')->and(wkPaid('carrier:%'))->toBe(1_000_000)->and(wkPaid('ws%:draft%'))->toBe(14_500_000);
});

it('the vendor contests: the deal goes to the resolver with the clocks stopped', function () {
    $judge = Judge::make();
    $d = wkRejected($judge);
    Deals::walk($d['deal'], [[EscrowEvent::ReturnLogged, 'origin']]);

    Livewire::actingAs($judge)->test(SellerCollection::class, ['ref' => $d['draft']->ref])->call('contest')->assertSee('A person will decide');

    expect(wkState())->toBe('disputed_pending_resolution')->and(DB::table('escrow_deals')->value('deadline_at'))->toBeNull();
});

it('the buyer can open a dispute from the parcel screen', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);

    Livewire::actingAs($judge)->test(ParcelArrived::class, ['ref' => $d['draft']->ref])->call('dispute')->assertSee('A person will decide');

    expect(wkState())->toBe('disputed_pending_resolution');
});

function wkDisputed($judge): array
{
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::Dispute, 'buyer']]);

    return $d;
}

it('the resolver sees what remains and the live difference, and cannot submit until it is zero', function () {
    $judge = Judge::make();
    $d = wkDisputed($judge);

    Livewire::actingAs($judge)->test(ResolverPanel::class, ['ref' => $d['draft']->ref])
        ->assertSeeText('₦150,000 held')
        ->set('buyer', '100000')->assertSeeText('₦50,000 still to allocate')->assertSet('balanced', false)
        ->set('seller', '50000.01')->assertSeeText('₦0.01 over')
        ->set('seller', '50000')->assertSeeText('₦0.00 left to allocate')->assertSet('balanced', true);
});

it('resolving pays exactly the split and closes the hold', function () {
    $judge = Judge::make();
    $d = wkDisputed($judge);

    Livewire::actingAs($judge)->test(ResolverPanel::class, ['ref' => $d['draft']->ref])
        ->set('buyer', '100000')->set('seller', '50000')->call('resolve')->assertSee('Resolved');

    expect(wkState())->toBe('resolved')->and((int) DB::table('kobo_holds')->value('remaining_minor'))->toBe(0)
        ->and(wkPaid('ws%:draft%'))->toBe(10_000_000);
});

it('a payee whose account changed needs the resolver\'s confirmation, and the evidence is shown', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    PayoutAccounts::store($judge->workspace_id, "seller:ws{$judge->workspace_id}", 'Test Bank', '2222222222');
    try {
        app(Engine::class)->escrow()->apply($d['deal'], EscrowEvent::Release, 'carrier', 'r');
    } catch (\WardenKobo\Warden\WardenTamperException) {
    }

    $c = Livewire::actingAs($judge)->test(ResolverPanel::class, ['ref' => $d['draft']->ref])
        ->assertSeeText('Payment blocked')->assertSeeText('payout account')->assertSeeText('Changed after approval')
        ->set('seller', '155000')->call('resolve')->assertSeeText('Confirm the new account');
    expect(wkState())->toBe('disputed_pending_resolution');

    $c->set('confirm', ['seller'])->call('resolve')->assertSee('Resolved');
    expect(wkState())->toBe('resolved');
});

it('B4: after the buyer opens a dispute the parcel screen offers no codes and says who decides', function () {
    $judge = \Tests\Support\Judge::make();
    \Tests\Support\Judge::enter($judge);
    $draft = app(\App\Deals\DealDrafting::class)->draft(['item' => 'Lamp', 'price_naira' => '9000', 'carrier_fee_naira' => '1000', 'origin' => 'jibowu', 'destination' => 'ojota'], \WardenKobo\Mcp\Context\DraftOrigin::App);
    $deal = app(\WardenKobo\Workspace\Engine::class)->warden()->approve($draft, $draft->payloadHash, (string) $draft->payload['parties']['approver']);
    $engine = app(\WardenKobo\Workspace\Engine::class);
    $engine->escrow()->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Dispatch, 'seller', 'b4-d');
    $engine->escrow()->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Arrive, 'carrier', 'b4-a');

    $c = \Livewire\Livewire::actingAs($judge)->test(\App\Livewire\ParcelArrived::class, ['ref' => $draft->ref]);
    $c->assertSee('Show my codes')->call('dispute');
    $c->assertDontSee('Show my codes')->assertDontSee('open a dispute')->assertSee('The platform dispute resolver decides');
    // a fresh load of the screen, as after a reload
    \Livewire\Livewire::actingAs($judge)->test(\App\Livewire\ParcelArrived::class, ['ref' => $draft->ref])
        ->assertDontSee('Show my codes')->assertDontSee('Get new codes')->assertSee('Dispute open')->assertSee('The platform dispute resolver decides');
});
