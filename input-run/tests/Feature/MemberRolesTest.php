<?php

declare(strict_types=1);

use App\Livewire\ArbiterPanel;
use App\Livewire\DriversPage;
use App\Livewire\FarmGate;
use App\Livewire\HaulageJob;
use App\Livewire\MillDispatch;
use App\Livewire\OrderApproval;
use App\Livewire\OrdersPage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Workspace\CurrentWorkspace;

// 18.2 (R22.5, R23.9, R25): the mill, its driver, the depot staff and the arbiter, each through the deal's own records and grants.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

/** A funded order: farmer approved, mill dispatched, driver arrived. */
function irArrivedOrder(): array
{
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($team['mill'])->test(MillDispatch::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($team['driver'])->test(HaulageJob::class, ['ref' => $draft->ref])->call('logArrival');

    return [$team, $farmer, $draft];
}

it('gives the mill its own order inbox and nobody else\'s', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $stranger = Members::farmer('Stranger');
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');

    Livewire::actingAs($team['mill'])->test(OrdersPage::class)->assertSee('Feed Mill')->assertSee('Paid into hold');
    Livewire::actingAs($farmer)->test(OrdersPage::class)->assertSee('Farmer');
    Livewire::actingAs($stranger)->test(OrdersPage::class)->assertDontSee('Paid into hold')->assertSee('No orders here yet.');
    $this->actingAs($team['mill'])->get("/orders/{$draft->ref}/dispatch")->assertOk()->assertSee('Dispatch proof');
    $this->actingAs($stranger)->get("/orders/{$draft->ref}/dispatch")->assertNotFound();
});

it('lets the mill invite a haulage driver by phone, and the driver accept in My orders (R23.9)', function () {
    Members::live();
    $mill = Members::make('Mill');
    $driver = Members::make('Driver');

    Livewire::actingAs($mill)->test(DriversPage::class)->set('phone', (string) $driver->phone)->call('send')->assertSet('error', null)->assertSee('Invited');
    expect(app(CarrierLinks::class)->defaultFor($mill->id))->toBeNull();

    $invite = (int) DB::table('wk_invites')->where('kind', 'carrier')->value('id');
    Livewire::actingAs($driver)->test(\App\Livewire\MessagesPage::class)->assertSee('invites you to haul feed');
    Livewire::actingAs($driver)->test(OrdersPage::class)->call('acceptInvite', $invite);
    expect(app(CarrierLinks::class)->defaultFor($mill->id))->toBe($driver->id);
    Livewire::actingAs($mill)->test(DriversPage::class)->assertSee('Accepted');
});

it('keeps another member\'s invite to its own phone', function () {
    Members::live();
    $mill = Members::make('Mill');
    $driver = Members::make('Driver');
    $other = Members::make('Other');
    app(CarrierLinks::class)->invite($mill, \WardenKobo\Accounts\PhoneNumber::parse((string) $driver->phone));
    $invite = (int) DB::table('wk_invites')->where('kind', 'carrier')->value('id');

    Livewire::actingAs($other)->test(OrdersPage::class)->call('acceptInvite', $invite)->assertSee('This invite is not for you.');
    expect(app(CarrierLinks::class)->defaultFor($mill->id))->toBeNull();
});

it('shows the driver the job screen only on its own order, and the code screen on arrival', function () {
    [$team, $farmer, $draft] = irArrivedOrder();
    $other = Members::make('Other driver');

    $this->actingAs($team['driver'])->get("/orders/{$draft->ref}/code")->assertOk();
    $this->actingAs($other)->get("/orders/{$draft->ref}/job")->assertNotFound();
    $this->actingAs($other)->get("/orders/{$draft->ref}/code")->assertNotFound();
    $this->actingAs($team['driver'])->get("/orders/{$draft->ref}/gate")->assertNotFound(); // the farmer's screen
});

it('lets only the arbiter, through the resolver grant, decide a dispute', function () {
    [$team, $farmer, $draft] = irArrivedOrder();
    $arbiter = Members::make('Arbiter');
    Members::grant($arbiter, 'resolver');
    Livewire::actingAs($farmer)->test(FarmGate::class, ['ref' => $draft->ref])->call('dispute');
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');

    $this->actingAs($team['mill'])->get("/orders/{$draft->ref}/resolve")->assertNotFound();
    $this->actingAs($farmer)->get("/orders/{$draft->ref}/resolve")->assertNotFound();
    $this->actingAs($arbiter)->get("/orders/{$draft->ref}/resolve")->assertOk();

    Livewire::actingAs($arbiter)->test(ArbiterPanel::class, ['ref' => $draft->ref])
        ->set('buyer', '182000')->set('seller', '0')->set('carrier', '0')->set('platform', '0')->call('resolve')->assertSet('done', 'Resolved');
    expect(DB::table('escrow_deals')->value('state'))->toBe('resolved');
});

it('gives depot staff the return screen of their own depot only', function () {
    [$team, $farmer, $draft] = irArrivedOrder();
    $staff = Members::make('Depot staff');
    $other = Members::make('Other depot staff');
    Members::grant($staff, 'origin', "depot:{$team['supplier']}");
    Members::grant($other, 'origin', 'depot:999');

    $this->actingAs($staff)->get("/orders/{$draft->ref}/return")->assertOk();
    $this->actingAs($other)->get("/orders/{$draft->ref}/return")->assertNotFound();
});

it('lets the owner tie a mill to a supplier with the grant command', function () {
    Members::live();
    $mill = Members::make('Mill');
    $id = Members::supplierId();

    expect(Artisan::call('warden:grant', ['phone' => (string) $mill->phone, 'role' => 'seller', '--scope' => "supplier:{$id}"]))->toBe(0)
        ->and(DB::table('wk_grants')->where('user_id', $mill->id)->where('role', 'seller')->value('scope_ref'))->toBe("supplier:{$id}");
});

it('seeds the live catalog once and prints the supplier ids', function () {
    expect(Artisan::call('inputrun:live'))->toBe(0);
    $first = DB::table('suppliers')->count();
    Artisan::call('inputrun:live');

    expect($first)->toBe(3)->and(DB::table('suppliers')->count())->toBe(3)
        ->and(Artisan::output())->toContain('supplier:')
        ->and(DB::table('payout_accounts')->count())->toBe(0); // no seeded accounts in the live workspace
});
