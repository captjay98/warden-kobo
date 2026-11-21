<?php

declare(strict_types=1);

use App\Livewire\DealsPage;
use App\Livewire\DriversPage;
use App\Livewire\MessagesPage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Workspace\CurrentWorkspace;

// 17.4 (R25, R26, R24, R23): the landing page, My deals, the inbox, My drivers, the claim-link refusal, in the waybill look.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('shows a signed-out visitor the landing page: what it is, four steps, try to rob it, sign up, sign in, judges and the honesty footer', function () {
    $this->get('/')->assertOk()
        ->assertSee(__('landing.hero.title'))->assertSee(__('landing.how.steps.0.title'))->assertSee(__('landing.how.steps.1.title'))->assertSee(__('landing.how.steps.2.title'))->assertSee(__('landing.heist.title'))
        ->assertSee('href="'.route('warden-kobo.member.signup').'"', false)->assertSee('href="'.route('warden-kobo.member.signin').'"', false)
        ->assertSee('Judges: try the sandbox')->assertSee('href="'.route('warden-kobo.judge.signup').'"', false)
        ->assertSee('no real money moves');
});

it('shows a member and a judge the same static landing at /, with no redirect (EDGE-R1.3, R7.4)', function () {
    $this->actingAs(Members::make('Ada'))->get('/')->assertOk();
    $this->actingAs(Judge::make())->get('/')->assertOk();
});

it('lists My deals with the member\'s own role, an empty state with Create a deal, and nothing of anyone else\'s', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);

    Livewire::actingAs($vendor)->test(DealsPage::class)->assertSee('HP EliteBook 840 G8')->assertSee(\App\Support\RoleLabel::for('seller'))->assertSee('href="'.route('deals.track', ['ref' => $draft->ref]).'"', false);
    Livewire::actingAs($buyer)->test(DealsPage::class)->assertDontSee('HP EliteBook 840 G8')->assertSee('Create a deal');
    $this->actingAs($vendor)->get('/deals')->assertOk()->assertSee('My deals');
    $this->get('/deals')->assertOk();
});

it('shows the driver the vendor\'s invite on My deals and in the inbox, and accepting makes the driver nameable', function () {
    $vendor = Members::make('Ada Okoro');
    $driver = Members::make('Musa Sani');
    app(CarrierLinks::class)->invite($vendor, PhoneNumber::parse((string) $driver->phone));

    Livewire::actingAs($driver)->test(MessagesPage::class)->assertSee('Ada Okoro')->assertSee('Simulated SMS');
    $c = Livewire::actingAs($driver)->test(DealsPage::class)->assertSee('Ada Okoro')->assertSee('Accept');
    $inviteId = (int) DB::table('wk_invites')->where('kind', 'carrier')->value('id');
    expect(app(CarrierLinks::class)->isLinked($vendor->id, $driver->id))->toBeFalse();

    $c->call('acceptInvite', $inviteId);

    expect(app(CarrierLinks::class)->isLinked($vendor->id, $driver->id))->toBeTrue();
});

it('lets the driver decline, and another member cannot accept the driver\'s invite', function () {
    $vendor = Members::make('Ada');
    $driver = Members::make('Musa');
    $other = Members::make('Other');
    app(CarrierLinks::class)->invite($vendor, PhoneNumber::parse((string) $driver->phone));
    $id = (int) DB::table('wk_invites')->where('kind', 'carrier')->value('id');

    Livewire::actingAs($other)->test(DealsPage::class)->call('acceptInvite', $id)->assertSee('not for you');
    Livewire::actingAs($driver)->test(DealsPage::class)->call('declineInvite', $id)->assertDontSee('Accept');

    expect(app(CarrierLinks::class)->isLinked($vendor->id, $driver->id))->toBeFalse();
});

it('shows only the member\'s own messages, newest first, marks them read and counts unread in the top bar', function () {
    $vendor = Members::make('Ada');
    $driver = Members::make('Musa');
    app(CarrierLinks::class)->invite($vendor, PhoneNumber::parse((string) $driver->phone));

    $this->actingAs($driver)->get('/deals')->assertSee('aria-label="1 unread message"', false);
    Livewire::actingAs($driver)->test(MessagesPage::class)->assertSee('invites you');
    $this->actingAs($driver)->get('/inbox')->assertOk()->assertDontSee('aria-label="1 unread message"', false);
    Livewire::actingAs($vendor)->test(MessagesPage::class)->assertDontSee('invites you')->assertSee('No messages');
});

it('lists My drivers with accepted and invited drivers, sends an invite and cancels one', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();
    $new = Members::make('Emeka Obi');

    $c = Livewire::actingAs($vendor)->test(DriversPage::class)->assertSee($driver->name)->assertSee('Accepted')
        ->set('phone', (string) $new->phone)->call('send')->assertSee('Emeka')->assertSee('Invited')->assertSee('Cancel invite');
    $id = (int) DB::table('wk_invites')->where('kind', 'carrier')->where('phone', $new->phone)->value('id');
    $c->call('cancel', $id)->assertDontSee('Cancel invite');

    expect(app(CarrierLinks::class)->pendingFrom($vendor->id))->toBe([]);
});

it('shows the used, expired and mismatch refusals in the waybill layout with no deal data', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);
    $token = (string) DB::table('warden_drafts')->value('token');

    $this->actingAs(Members::make('Late'))->get('/d/'.$token)->assertStatus(410)->assertSee('This link cannot be used')->assertSee('Nothing was paid')->assertDontSee('HP EliteBook')->assertDontSee($vendor->name);
    $this->actingAs($vendor)->get('/d/'.$token)->assertStatus(410)->assertDontSee('HP EliteBook');

    $fresh = Members::draft($vendor, $driver, 'Samsung 43 TV');
    $freshToken = (string) DB::table('warden_drafts')->where('id', $fresh->id)->value('token');
    $this->actingAs($vendor)->get('/d/'.$freshToken)->assertStatus(403)->assertSee('cannot take this role')->assertDontSee('Samsung');
});

it('puts My deals, Inbox with its unread badge and Account in the top bar of a member\'s screens, and no member nav for a judge', function () {
    $member = Members::make('Ada');
    $this->actingAs($member)->get('/deals')->assertSee('aria-label="Account"', false)->assertSee('href="/inbox"', false)->assertSee('href="/profile"', false)->assertSee('href="/drivers"', false);
    $this->actingAs(Judge::make())->get('/console')->assertDontSee('aria-label="Account"', false);
});

it('loads the signed-in user as the package\'s user model, so a real session is a member and not a bare row (found by the 17.4 browser run)', function () {
    $member = Members::make('Ada');

    auth()->guard()->loginUsingId($member->id);

    expect(config('auth.providers.users.model'))->toBe(\WardenKobo\Auth\WkUser::class)
        ->and(auth()->user())->toBeInstanceOf(\WardenKobo\Auth\WkUser::class);
});

it('shows the next step on My deals in words, never as a translation key (found by the first live deploy)', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer] = Members::trio();
    $draft = Members::draft($vendor, $driver);
    Members::claim($buyer, $draft);
    Livewire::actingAs($buyer)->test(App\Livewire\DealApproval::class, ['ref' => $draft->ref])->call('approve');

    $this->actingAs($vendor)->get('/deals')->assertOk()
        ->assertSee('Send the parcel at the origin park before')
        ->assertDontSee('next::')->assertDontSee('next.funded');
});

it('shows a drafted deal on My deals without a raw translation key', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();
    Members::draft($vendor, $driver);

    $this->actingAs($vendor)->get('/deals')->assertOk()->assertDontSee('next::')->assertDontSee('next.drafted');
});

it('B5: a never-approved draft sits under "Drafts waiting for you", not under Open, and an expired one is gone from Open', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();
    $fresh = Members::draft($vendor, $driver);
    $stale = Members::draft($vendor, $driver);
    DB::table('warden_drafts')->where('id', $stale->id)->update(['expires_at' => now()->subHour()]);

    Livewire::actingAs($vendor)->test(DealsPage::class)->assertSee('Drafts waiting for you')->assertSee('href="'.route('deals.track', ['ref' => $fresh->ref]).'"', false)
        ->assertDontSee('href="'.route('deals.track', ['ref' => $stale->ref]).'"', false)->assertSee('Open · 0');
});
