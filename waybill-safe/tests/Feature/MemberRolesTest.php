<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\DealApproval;
use App\Livewire\DispatchProof;
use App\Livewire\OriginReturn;
use App\Livewire\ParcelArrived;
use App\Livewire\ResolverPanel;
use App\Livewire\SellerCollection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Deals\MyDeals;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Workspace\CurrentWorkspace;

// 17.2 (R22.5, R25): the driver, the park staff and the resolver. Park staff and the resolver hold grants made by the owner command only.

uses(DatabaseMigrations::class);

beforeEach(fn () => Storage::fake('local'));
afterEach(fn () => CurrentWorkspace::clear());

/** A funded and dispatched deal Jibowu to Kawo; the parcel is at the destination park when `$arrive` is true. */
function wkRolesDeal(bool $arrive = true): array
{
    $w = Members::trio();
    $draft = Members::draft($w['vendor'], $w['driver']);
    Members::claim($w['buyer'], $draft);
    Livewire::actingAs($w['buyer'])->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($w['vendor'])->test(DispatchProof::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    if ($arrive) {
        Livewire::actingAs($w['driver'])->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival');
    }

    return $w + ['draft' => $draft, 'deal' => Deal::findByDraft((int) $w['buyer']->workspace_id, $draft->id)];
}

it('shows the driver the job in My deals once the vendor names them, with the driver role', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'draft' => $draft] = wkRolesDeal(false);

    $rows = app(MyDeals::class)->for($driver);

    expect(array_map(fn ($r) => [$r->ref, $r->roleKey], $rows))->toBe([[$draft->ref, 'carrier']])
        ->and(app(MyDeals::class)->for(Members::make('Stranger')))->toBe([]);
});

it('lets park staff with a grant scoped to the park log the return, and refuses staff of another park', function () {
    ['driver' => $driver, 'buyer' => $buyer, 'draft' => $draft, 'deal' => $deal, 'vendor' => $vendor] = wkRolesDeal();
    $codes = app(PartyGate::class)->issueCodes($buyer, $deal);
    Livewire::actingAs($driver)->test(CodeEntryPanel::class, ['ref' => $draft->ref])->set('code', $codes['reject'])->call('submit');
    expect(DB::table('escrow_deals')->value('state'))->toBe('rejected_in_return_transit');

    $jibowu = Members::make('Jibowu staff', account: false);
    $ojota = Members::make('Ojota staff', account: false);
    Members::grant($jibowu, 'origin', 'jibowu');
    Members::grant($ojota, 'origin', 'ojota');

    Livewire::actingAs($ojota)->test(OriginReturn::class, ['ref' => $draft->ref])->assertNotFound();
    $this->actingAs($jibowu)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.return', ['ref' => $draft->ref]));
    Livewire::actingAs($jibowu)->test(OriginReturn::class, ['ref' => $draft->ref])->call('logReturn');

    expect(DB::table('escrow_deals')->value('state'))->toBe('return_at_origin')
        ->and((int) DB::table('escrow_events')->where('event', 'return_logged')->value('actor_user_id'))->toBe($jibowu->id);
    Livewire::actingAs($vendor)->test(SellerCollection::class, ['ref' => $draft->ref])->call('confirm');
    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_returned_refunded');
});

it('gives destination staff a view of the arrival, but not the driver\'s action', function () {
    ['draft' => $draft] = wkRolesDeal(false);
    $kawo = Members::make('Kawo staff', account: false);
    Members::grant($kawo, 'destination', 'kawo');

    $this->actingAs($kawo)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.arrival', ['ref' => $draft->ref]));
    expect(fn () => Livewire::actingAs($kawo)->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival'))->toThrow(UnauthorizedActorException::class);
    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched');
});

it('opens the resolver panel only to the resolver grant, and only a resolver can resolve', function () {
    ['driver' => $driver, 'buyer' => $buyer, 'draft' => $draft, 'deal' => $deal] = wkRolesDeal();
    Livewire::actingAs($buyer)->test(ParcelArrived::class, ['ref' => $draft->ref])->call('dispute');
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');
    $arbiter = Members::make('Resolver', account: false);
    Members::grant($arbiter, 'resolver');

    foreach ([$buyer, $driver] as $party) {
        Livewire::actingAs($party)->test(ResolverPanel::class, ['ref' => $draft->ref])->assertNotFound();
    }
    $this->actingAs($arbiter)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.resolve', ['ref' => $draft->ref]));
    Livewire::actingAs($arbiter)->test(ResolverPanel::class, ['ref' => $draft->ref])->set('buyer', '100000')->set('seller', '50000')->call('resolve')->assertSee('Resolved');
    expect(DB::table('escrow_deals')->value('state'))->toBe('resolved')
        ->and((int) DB::table('escrow_events')->where('event', 'resolve')->value('actor_user_id'))->toBe($arbiter->id);
});

it('never gives a non-buyer the Release or Reject Code screen, whatever grant they hold', function () {
    ['draft' => $draft] = wkRolesDeal();
    $kawo = Members::make('Kawo staff', account: false);
    Members::grant($kawo, 'destination', 'kawo');

    Livewire::actingAs($kawo)->test(ParcelArrived::class, ['ref' => $draft->ref])->assertNotFound();
    expect(DB::table('escrow_codes')->count())->toBe(0);
});

it('B6: destination staff see the deal, its state and "nothing for you to do", never a blank page', function () {
    ['draft' => $draft] = wkRolesDeal(false);
    $kawo = Members::make('Kawo staff', account: false);
    Members::grant($kawo, 'destination', 'kawo');

    $this->actingAs($kawo)->get("/deals/{$draft->ref}/arrival")->assertOk()->assertSee('Destination Motor Park')->assertSee('HP EliteBook')->assertSee('Nothing for you to do on this deal')
        ->assertSee('On the way')->assertDontSee('Your fee');
});
