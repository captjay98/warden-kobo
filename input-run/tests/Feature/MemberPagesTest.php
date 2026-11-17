<?php

declare(strict_types=1);

use App\Livewire\MessagesPage;
use App\Livewire\OrdersPage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Livewire\SignUp;
use WardenKobo\Workspace\CurrentWorkspace;

// 18.4 (R25, R26, R24): the landing page, sign-up, My orders and the inbox in InputRun's words.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

it('shows a signed-out visitor the landing page: what it is, three steps, sign up, sign in, judges and the honesty footer', function () {
    $this->get('/')->assertOk()
        ->assertSee(__('landing.title'))->assertSee(__('landing.steps.1.title'))->assertSee(__('landing.steps.2.title'))->assertSee(__('landing.steps.3.title'))
        ->assertSee('Sample Feed Mill Catalog')
        ->assertSee('href="'.route('warden-kobo.member.signup').'"', false)->assertSee('href="'.route('warden-kobo.member.signin').'"', false)
        ->assertSee('Judges: try the sandbox')->assertSee('href="'.route('warden-kobo.judge.signup').'"', false)
        ->assertSee('No real money moves');
});

it('sends a member to My orders and a judge to the console', function () {
    $this->actingAs(Members::farmer('Ada'))->get('/')->assertRedirect('/orders');
    $this->actingAs(Judge::make())->get('/')->assertRedirect('/console');
});

it('sends a signed-out visitor from the member pages to member sign-in', function (string $path) {
    $this->get($path)->assertRedirect(route('warden-kobo.member.signin'));
})->with(['/orders', '/inbox', '/drivers']);

it('makes a farmer, with a farm and the farm gate, from the sign-up screen', function () {
    $this->get(route('warden-kobo.member.signup'))->assertOk()->assertSee('InputRun');

    Livewire::test(SignUp::class)->set('name', 'Ngozi Eze')->set('phone', '08031234567')->set('password', 'long-password')->call('submit');

    $id = (int) DB::table('users')->where('kind', 'member')->value('id');
    expect(DB::table('farm_profiles')->where('user_id', $id)->value('farm_name'))->toBe("Ngozi Eze's farm")
        ->and(DB::table('wk_grants')->where('user_id', $id)->where('role', 'destination')->count())->toBe(1);
});

it('lists My orders with the member\'s own role and an empty state that offers Buy feed', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $other = Members::farmer('Bola');
    $draft = Members::order($farmer);

    Livewire::actingAs($farmer)->test(OrdersPage::class)->assertSee('Farmer')->assertSee('href="'.route('orders.track', ['ref' => $draft->ref]).'"', false);
    Livewire::actingAs($other)->test(OrdersPage::class)->assertDontSee($draft->ref)->assertSee('Buy feed');
    $this->actingAs($farmer)->get('/orders')->assertOk()->assertSee('My orders');
});

it('shows the member only their own inbox', function () {
    Members::live();
    $a = Members::make('Ada');
    $b = Members::make('Bola');
    app(\WardenKobo\Inbox\Notifier::class)->to($a, 'test', 'carrier_invite', ['from' => 'Kano Mill']);

    Livewire::actingAs($a)->test(MessagesPage::class)->assertSee('Kano Mill')->assertSee('Simulated SMS');
    Livewire::actingAs($b)->test(MessagesPage::class)->assertDontSee('Kano Mill');
});

it('shows the next step on My orders in words, never as a translation key (found by the first live deploy)', function () {
    Members::mill();
    $farmer = Members::farmer();
    Members::order($farmer);

    $this->actingAs($farmer)->get('/orders')->assertOk()->assertDontSee('next::')->assertDontSee('next.drafted')->assertDontSee('next.funded');
});
