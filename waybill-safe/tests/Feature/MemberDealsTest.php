<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\CreateDeal;
use App\Livewire\DealApproval;
use App\Livewire\DealTracking;
use App\Livewire\DispatchProof;
use App\Livewire\ParcelArrived;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Escrow\Deal;
use WardenKobo\Workspace\CurrentWorkspace;

// 17.1 (R22, R23, R14.1): WaybillSafe's deals run on members. The role of every action comes from PartyGate and the deal's own party rows.

uses(DatabaseMigrations::class);

beforeEach(fn () => Storage::fake('local'));
afterEach(fn () => CurrentWorkspace::clear());

function wkMemberForm(object $vendor, array $over = [])
{
    $c = Livewire::actingAs($vendor)->test(CreateDeal::class)
        ->set('item', 'HP EliteBook 840 G8')->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
        ->set('origin', 'jibowu')->set('destination', 'kawo');
    foreach ($over as $k => $v) {
        $c->set($k, $v);
    }

    return $c;
}

it('drafts as the vendor with an accepted driver: party rows, member refs, an unnamed buyer and a buyer link', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();

    wkMemberForm($vendor, ['driver' => (string) $driver->id])->call('create')->assertHasNoErrors()->assertSee('/d/');

    $draft = DB::table('warden_drafts')->first();
    $payload = json_decode($draft->payload, true);
    $roles = DB::table('deal_parties')->where('draft_id', $draft->id)->pluck('user_id', 'role')->all();
    expect($payload['parties']['seller'])->toBe("user:{$vendor->id}")->and($payload['parties']['proposer'])->toBe("user:{$vendor->id}")
        ->and($payload['parties']['carrier'])->toBe("user:{$driver->id}")->and($payload['parties']['approver'])->not->toStartWith('buyer:ws')
        ->and($roles)->toBe(['proposer' => $vendor->id, 'seller' => $vendor->id, 'carrier' => $driver->id])
        ->and(DB::table('wk_invites')->where('draft_id', $draft->id)->where('kind', 'buyer_link')->count())->toBe(1);
});

it('refuses a driver who has not accepted, or who only has a pending invite (R23.9)', function () {
    $vendor = Members::make('Vendor');
    $stranger = Members::make('Stranger');
    $pending = Members::make('Pending');
    app(\WardenKobo\Invites\CarrierLinks::class)->invite($vendor, \WardenKobo\Accounts\PhoneNumber::parse((string) $pending->phone));

    foreach ([$stranger, $pending] as $driver) {
        wkMemberForm($vendor, ['driver' => (string) $driver->id])->call('create')->assertSee('accepted');
    }
    wkMemberForm($vendor)->call('create')->assertSee('driver');

    expect(DB::table('warden_drafts')->count())->toBe(0)->and(DB::table('deal_parties')->count())->toBe(0);
});

it('V1 lists the vendor\'s accepted drivers and starts an invite from "Add a driver by phone"', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();
    $new = Members::make('Newcomer');

    Livewire::actingAs($vendor)->test(CreateDeal::class)
        ->assertSee('Driver')->assertSee('Add a driver by phone')
        ->set('driver_phone', (string) $new->phone)->call('addDriver')->assertSee('can make the deal when');

    expect(DB::table('wk_invites')->where('kind', 'carrier')->where('phone', $new->phone)->count())->toBe(1);
});

it('a member needs a saved payout account and a verified phone to draft', function () {
    ['driver' => $driver] = Members::trio();
    $noAccount = Members::make('NoAccount', account: false);

    wkMemberForm($noAccount, ['driver' => (string) $driver->id])->call('create')->assertSee('payout account');
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

it('the buyer link sends a signed-out visitor to sign in, and a member who claims it to the deal', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    $token = (string) DB::table('warden_drafts')->value('token');

    $this->get('/d/'.$token)->assertRedirect(route('warden-kobo.member.signin'));
    $this->actingAs($buyer)->get('/d/'.$token)->assertRedirect(route('deals.pay', ['ref' => $draft->ref]));
    expect(DB::table('deal_parties')->where('draft_id', $draft->id)->whereIn('role', ['approver', 'buyer'])->pluck('user_id')->unique()->all())->toBe([$buyer->id]);
});

it('a second member opening a claimed link is refused and sees no deal data', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    $token = (string) DB::table('warden_drafts')->value('token');
    $other = Members::make('Other');
    Members::claim($buyer, $draft);

    $this->actingAs($other)->get('/d/'.$token)->assertStatus(410)->assertDontSee('HP EliteBook')->assertDontSee('155,000')->assertSee('already been used');
    Livewire::actingAs($other)->test(DealApproval::class, ['ref' => $draft->ref])->assertNotFound();
});

it('runs the whole path through members and writes each actor beside the event', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);

    Livewire::actingAs($buyer)->test(DealApproval::class, ['ref' => $draft->ref])->call('approve')->assertSee('is held');
    Livewire::actingAs($vendor)->test(DispatchProof::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit')->assertSee('Sent');
    Livewire::actingAs($driver)->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival');
    $deal = Deal::findByDraft((int) $buyer->workspace_id, $draft->id);
    $codes = app(PartyGate::class)->issueCodes($buyer, $deal);
    Livewire::actingAs($driver)->test(CodeEntryPanel::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSee('Released');

    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released')
        ->and(DB::table('escrow_events')->whereNotNull('actor_user_id')->orderBy('id')->pluck('actor_user_id', 'event')->all())
        ->toMatchArray(['dispatch' => $vendor->id, 'arrive' => $driver->id, 'release' => $driver->id]);
    expect(DB::table('warden_approvals')->value('approver_ref'))->toBe("user:{$buyer->id}");
    $credit = fn (string $user) => (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->where('a.ref', "user:{$user}")->where('e.direction', 'credit')->sum('e.amount_minor');
    expect($credit((string) $vendor->id))->toBe(14_775_000)->and($credit((string) $driver->id))->toBe(500_000);
});

it('shows the buyer\'s code screen to the buyer only, and issues no code to anyone else', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);
    Livewire::actingAs($buyer)->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($vendor)->test(DispatchProof::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($driver)->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival');

    foreach ([$vendor, $driver] as $other) {
        Livewire::actingAs($other)->test(ParcelArrived::class, ['ref' => $draft->ref])->assertNotFound();
    }
    Livewire::actingAs($buyer)->test(ParcelArrived::class, ['ref' => $draft->ref])->assertOk();
    expect(DB::table('escrow_codes')->count())->toBe(0);
});

it('a party in the wrong role is refused by the gate (the buyer cannot confirm a collection), and the buyer cancels through it', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);
    Livewire::actingAs($buyer)->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');

    expect(fn () => Livewire::actingAs($buyer)->test(\App\Livewire\SellerCollection::class, ['ref' => $draft->ref])->call('confirm'))->toThrow(UnauthorizedActorException::class);
    expect(DB::table('escrow_deals')->value('state'))->toBe('funded');

    Livewire::actingAs($buyer)->test(DealTracking::class, ['ref' => $draft->ref])->call('cancel');
    expect(DB::table('escrow_deals')->value('state'))->toBe('cancelled_refunded');
});

it('opens each member\'s own role screen at /deals/{ref}, by role and state (design 20.7)', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);

    $this->actingAs($buyer)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.pay', ['ref' => $draft->ref]));
    Livewire::actingAs($buyer)->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');
    $this->actingAs($vendor)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.dispatch', ['ref' => $draft->ref]));
    $this->actingAs($driver)->get("/deals/{$draft->ref}")->assertRedirect(route('deals.arrival', ['ref' => $draft->ref]));
    $this->actingAs($buyer)->get("/deals/{$draft->ref}")->assertOk()->assertSee('Deal WS-'.$draft->ref);
    $this->actingAs(Members::make('Stranger'))->get("/deals/{$draft->ref}")->assertNotFound();
});
