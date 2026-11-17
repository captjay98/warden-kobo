<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Mcp\WaybillSafeServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Workspace\CurrentWorkspace;

// Review A2 (R20.25, design 19.5a): the same refusal as InputRun, on the GET route and on the Livewire action. A bearer
// token on top of a person's session can never approve.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z'));
afterEach(fn () => CurrentWorkspace::clear());

function wsOpenDeal(): array
{
    $judge = Judge::make('Ada');
    Judge::enter($judge);
    $draft = app(DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], DraftOrigin::App, null);
    $bearer = ConnectionTokens::issue($judge, 'Kiro', WaybillSafeServer::ABILITY)['plain'];

    return [$judge, $draft, $bearer];
}

it('the deal link refuses a bearer token that rides on a signed-in session, as HTML and as JSON', function () {
    [$judge, $draft, $bearer] = wsOpenDeal();

    $this->actingAs($judge)->withHeader('Authorization', 'Bearer '.$bearer)->get('/d/'.$draft->token)->assertForbidden();
    $this->actingAs($judge)->withHeader('Authorization', 'Bearer '.$bearer)->getJson('/d/'.$draft->token)->assertForbidden();
    $this->actingAs($judge)->withHeader('Authorization', 'Bearer '.$bearer)->get('/deals/'.$draft->ref.'/pay')->assertForbidden();
    $this->flushHeaders()->actingAs($judge)->get('/d/'.$draft->token)->assertOk();

    expect(DB::table('escrow_deals')->count())->toBe(0);
});

it('the Livewire update that carries approve refuses the bearer too, and no deal is created', function () {
    [$judge, $draft, $bearer] = wsOpenDeal();
    expect(Livewire::getPersistentMiddleware())->toContain(RefuseBearerOnApproval::class);

    $html = $this->actingAs($judge)->get('/d/'.$draft->token)->assertOk()->getContent();
    preg_match('/wire:snapshot="([^"]+)"/', $html, $m);
    $snapshot = html_entity_decode($m[1], ENT_QUOTES);
    $payload = ['components' => [['snapshot' => $snapshot, 'updates' => new stdClass(), 'calls' => [['path' => '', 'method' => 'approve', 'params' => []]]]], '_token' => csrf_token()];

    $this->actingAs($judge)->withHeaders(['Authorization' => 'Bearer '.$bearer, 'X-Livewire' => 'true'])->postJson(\Livewire\Mechanisms\HandleRequests\EndpointResolver::updatePath(), $payload)->assertForbidden();
    expect(DB::table('escrow_deals')->count())->toBe(0)->and(DB::table('kobo_holds')->count())->toBe(0);

    // The same call without the bearer is the person approving, and it works.
    $this->flushHeaders()->actingAs($judge)->withHeaders(['X-Livewire' => 'true'])->postJson(\Livewire\Mechanisms\HandleRequests\EndpointResolver::updatePath(), $payload)->assertOk();
    expect(DB::table('escrow_deals')->count())->toBe(1);
});
