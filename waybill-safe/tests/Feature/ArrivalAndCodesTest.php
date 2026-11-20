<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\ParcelArrived;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 10.5 (R14.4, R7): the driver logs arrival, the buyer inspects and gets codes once, the driver enters a code.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

function wkCredited(string $refLike): int
{
    return (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
        ->where('a.ref', 'like', $refLike)->where('e.direction', 'credit')->sum('e.amount_minor');
}

it('the driver logs arrival: the deal is arrived and the buyer gets an SMS with no code in it', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller']]);

    Livewire::actingAs($judge)->test(ArrivalPanel::class, ['ref' => $d['draft']->ref])
        ->assertSee('Kawo')->assertSee('₦5,000')->call('logArrival')->assertSee('Arrival logged');

    expect(DB::table('escrow_deals')->value('state'))->toBe('arrived')
        ->and(DB::table('sms_messages')->value('body'))->toBe('Your parcel arrived. Open your link to see your release and reject codes.');
});

it('the buyer screen says to open the carton first and offers to show the codes once', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);

    Livewire::actingAs($judge)->test(ParcelArrived::class, ['ref' => $d['draft']->ref])
        ->assertSeeText('Open the carton first')->assertSeeText('The vendor is paid ₦147,750 and the driver ₦5,000.')
        ->assertSee('You get ₦145,000 back when it arrives there');
});

function wkCodes(int $deal): array
{
    return app(Engine::class)->codes()->issue($deal);
}

it('the release code pays ₦147,750, ₦5,000 and ₦2,250', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    $codes = wkCodes($d['deal']);

    Livewire::actingAs($judge)->test(CodeEntryPanel::class, ['ref' => $d['draft']->ref])
        ->assertSee("you're paid ₦5,000 whichever code they give", escape: false)->assertSee("Ask the buyer for the code", escape: false)->assertDontSee("drawer bar")
        ->set('code', $codes['release'])->call('submit')->assertSee('Released');

    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released')
        ->and(wkCredited('seller:%'))->toBe(14_775_000)->and(wkCredited('carrier:%'))->toBe(500_000)->and(wkCredited('platform'))->toBe(225_000);
});

it('the reject code pays the driver ₦5,000 and sends the parcel back', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    $codes = wkCodes($d['deal']);

    Livewire::actingAs($judge)->test(CodeEntryPanel::class, ['ref' => $d['draft']->ref])->set('code', $codes['reject'])->call('submit')->assertSee('Rejected');

    expect(DB::table('escrow_deals')->value('state'))->toBe('rejected_in_return_transit')->and(wkCredited('carrier:%'))->toBe(500_000);
});

it('a wrong code says how many tries are left, and five lock entry', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    $codes = wkCodes($d['deal']);
    $wrong = collect(['1111', '2222', '3333'])->first(fn ($c) => ! in_array($c, $codes, true));
    $c = Livewire::actingAs($judge)->test(CodeEntryPanel::class, ['ref' => $d['draft']->ref]);

    $c->set('code', $wrong)->call('submit')->assertSee('4 tries left');
    for ($i = 0; $i < 4; $i++) {
        $c->set('code', $wrong)->call('submit');
    }
    $c->set('code', $codes['release'])->call('submit')->assertSee('Too many wrong codes');
    expect(DB::table('escrow_deals')->value('state'))->toBe('arrived');
});

it('refuses anything but four digits without counting it', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    wkCodes($d['deal']);

    Livewire::actingAs($judge)->test(CodeEntryPanel::class, ['ref' => $d['draft']->ref])->set('code', '12a')->call('submit')->assertHasErrors('code');
    expect(DB::table('escrow_code_attempts')->value('failed_count'))->toBeNull();
});
