<?php

declare(strict_types=1);

use App\Livewire\CreateDeal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// deal-deadlines D2.2 (DL-R7.1 to R7.4)

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkForm()
{
    $judge = Judge::make();
    Judge::enter($judge);

    return Livewire::actingAs($judge)->test(CreateDeal::class);
}

it('Jibowu to Kawo shows the summary line with 1 day and 4 days', function () {
    wkForm()->assertSee('Hand it to a motor park driver within 1 day. It arrives within 4 days.');
});

it('changing a park resets both times to the new route defaults', function () {
    wkForm()->set('dispatch_hours', '48')->set('transit_hours', '168')->set('destination', 'ojota')
        ->assertSet('dispatch_hours', '24')->assertSet('transit_hours', '24')->assertSee('It arrives within 1 day.');
});

it('the selects offer only values inside the bounds', function () {
    $html = wkForm()->html();
    preg_match('/id="dispatch_hours".*?<\/select>/s', $html, $d);
    preg_match('/id="transit_hours".*?<\/select>/s', $html, $t);
    preg_match_all('/<option value="(\d+)"/', $d[0], $dv);
    preg_match_all('/<option value="(\d+)"/', $t[0], $tv);
    expect($dv[1])->toBe(['12', '24', '48', '72'])->and($tv[1])->toBe(['12', '24', '48', '72', '96', '120', '144', '168']);
});

it('a snapshot edited to 500 hours is refused and writes no draft', function () {
    wkForm()->set('item', 'Lamp')->set('price_naira', '1000')->set('carrier_fee_naira', '500')->set('transit_hours', '500')->call('create')
        ->assertSet('link', null)->assertSee('Choose a delivery time between 12 hours and 7 days');
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

it('the next-step line reads the draft windows', function () {
    wkForm()->set('item', 'Lamp')->set('price_naira', '1000')->set('carrier_fee_naira', '500')->set('dispatch_hours', '48')->call('create')
        ->assertSee('Hand the parcel to the motor park driver within 2 days');
});
