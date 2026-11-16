<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Livewire\CreateDeal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Workspace\CurrentWorkspace;

// 10.2 (R14.1, R20.19): the vendor creates a draft and an unguessable /d/{token} link; form and DealDrafting agree.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkDealInput(): array
{
    return ['item' => 'HP EliteBook 840 G8, 16GB / 512GB', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'];
}

it('quotes the reference deal: buyer pays 155,000, platform fee 2,250, vendor receives 147,750', function () {
    Judge::enter(Judge::make());

    $q = app(DealDrafting::class)->quote(wkDealInput());

    expect($q['payload']['total_minor'])->toBe(15_500_000)->and($q['payload']['platform_fee_minor'])->toBe(225_000)
        ->and($q['seller_receives_minor'])->toBe(14_775_000)->and($q['payload']['fee_bps'])->toBe(150)
        ->and($q['payload']['return_fee_minor'])->toBe(500_000)
        ->and(DB::table('warden_drafts')->count())->toBe(0);
});

it('refuses bad money text, the same park twice and an unknown park', function (array $over) {
    Judge::enter(Judge::make());

    app(DealDrafting::class)->quote(array_replace(wkDealInput(), $over));
})->throws(InvalidArgumentException::class)->with([
    [['price_naira' => '1.5e5']], [['price_naira' => '-5']], [['carrier_fee_naira' => '']], [['destination' => 'jibowu']], [['origin' => 'nowhere']],
]);

it('the screen shows the live breakdown from the planner', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    Livewire::actingAs($judge)->test(CreateDeal::class)
        ->set('item', 'HP EliteBook')->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
        ->set('origin', 'jibowu')->set('destination', 'kawo')
        ->assertSee('Buyer pays ₦155,000')->assertSee('Platform fee − ₦2,250')->assertSee('You receive ₦147,750');
});

it('creating the deal stores one draft and shows a /d/{token} link with at least 128 bits of randomness', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $c = Livewire::actingAs($judge)->test(CreateDeal::class)
        ->set('item', 'HP EliteBook')->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
        ->set('origin', 'jibowu')->set('destination', 'kawo')->call('create');

    $draft = DB::table('warden_drafts')->first();
    expect(DB::table('warden_drafts')->count())->toBe(1)->and(strlen($draft->token))->toBeGreaterThanOrEqual(43)
        ->and($draft->token)->toMatch('/^[A-Za-z0-9_-]+$/')->and($draft->origin)->toBe('app');
    $c->assertSee(url('/d/'.$draft->token));
});

it('the form and DealDrafting give the same payload hash for the same input', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    Livewire::actingAs($judge)->test(CreateDeal::class)
        ->set('item', wkDealInput()['item'])->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
        ->set('origin', 'jibowu')->set('destination', 'kawo')->call('create');
    $viaForm = DB::table('warden_drafts')->value('payload_hash');

    $viaService = app(DealDrafting::class)->draft(wkDealInput(), DraftOrigin::Mcp);

    expect($viaService->payloadHash)->toBe($viaForm);
});

it('the payload carries the parties, parks and the payout account fingerprints of the moment', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $p = app(DealDrafting::class)->quote(wkDealInput())['payload'];

    expect($p['parties'])->toBe(['approver' => "buyer:ws{$judge->workspace_id}", 'proposer' => "seller:ws{$judge->workspace_id}", 'seller' => "seller:ws{$judge->workspace_id}", 'carrier' => "carrier:ws{$judge->workspace_id}"])
        ->and($p['locations'])->toBe(['origin' => 'jibowu', 'destination' => 'kawo'])
        ->and($p['payout_accounts']['seller'])->toStartWith('pa_')->and($p['payout_accounts']['carrier'])->toStartWith('pa_');
});

it('the page needs a signed-in judge', function () {
    $this->get('/deals/new')->assertRedirect(route('warden-kobo.judge.login'));
    $this->actingAs(Judge::make())->get('/deals/new')->assertOk()->assertSee('What are you selling?');
});
