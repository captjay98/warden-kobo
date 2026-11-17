<?php

declare(strict_types=1);

use App\Livewire\OrderApproval;
use App\Mcp\InputRunServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Workspace\CurrentWorkspace;

// 11B.6 (R20.25, R20.1, design 19.5a): an MCP token plus the approval link can never approve. Approval needs the farmer's
// own signed-in session, and a request that also carries a bearer token is refused.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z'));
afterEach(fn () => CurrentWorkspace::clear());

function irOpenOrder(): array
{
    $judge = Judge::make('Ada');
    Judge::enter($judge);
    $draft = Orders::draft();
    $bearer = ConnectionTokens::issue($judge, 'Kiro', InputRunServer::ABILITY)['plain'];
    CurrentWorkspace::clear();
    auth()->forgetGuards();

    return [$judge, $draft, $bearer];
}

function irNothingMoved(): void
{
    expect(DB::table('escrow_deals')->count())->toBe(0)->and(DB::table('kobo_holds')->count())->toBe(0)->and(DB::table('kobo_entries')->count())->toBe(0)
        ->and(DB::table('warden_approvals')->count())->toBe(0);
}

it('bearer only, link only and both together: a browser is sent to sign in and the order stays an open draft', function () {
    [, $draft, $bearer] = irOpenOrder();

    $this->get('/o/'.$draft->token)->assertRedirect(route('warden-kobo.judge.login'));
    $this->withHeader('Authorization', 'Bearer '.$bearer)->get('/o/'.$draft->token)->assertRedirect(route('warden-kobo.judge.login'));
    $this->withHeaders(['Authorization' => 'Bearer '.$bearer, 'Accept' => 'text/html'])->get('/o/'.$draft->token)->assertRedirect(route('warden-kobo.judge.login'));

    irNothingMoved();
});

it('JSON requests with or without the bearer get 401', function () {
    [, $draft, $bearer] = irOpenOrder();

    $this->getJson('/o/'.$draft->token)->assertUnauthorized();
    $this->withHeader('Authorization', 'Bearer '.$bearer)->getJson('/o/'.$draft->token)->assertUnauthorized();

    irNothingMoved();
});

it('a bearer header on top of a valid session is refused with 403', function () {
    [$judge, $draft, $bearer] = irOpenOrder();

    $this->actingAs($judge)->withHeader('Authorization', 'Bearer '.$bearer)->get('/o/'.$draft->token)->assertForbidden();
    $this->actingAs($judge)->withHeader('Authorization', 'Bearer '.$bearer)->getJson('/o/'.$draft->token)->assertForbidden();
    // The Livewire update request that carries the approve action runs the same refusal.
    expect(Livewire::getPersistentMiddleware())->toContain(WardenKobo\Http\Middleware\RefuseBearerOnApproval::class);

    irNothingMoved();
});

it('after signing in the browser lands on F2, says the AI cannot approve, and the farmer\'s approval works', function () {
    [$judge, $draft] = irOpenOrder();

    $this->get('/o/'.$draft->token)->assertRedirect(route('warden-kobo.judge.login'));
    $this->post(route('warden-kobo.judge.login.store'), ['name' => 'Ada', 'password' => 'password-one'])->assertRedirect(url('/o/'.$draft->token));
    $this->get('/o/'.$draft->token)->assertOk()->assertSee('Your AI cannot approve, even with the link.');

    Livewire::actingAs($judge)->test(OrderApproval::class, ['token' => $draft->token])->call('approve')->assertSee('is held');
    expect(DB::table('escrow_deals')->count())->toBe(1)->and((int) DB::table('kobo_holds')->value('remaining_minor'))->toBe(18_700_000);
});

it('a session of another workspace is refused', function () {
    [, $draft] = irOpenOrder();
    $other = Judge::make('Bola');

    $this->actingAs($other)->get('/o/'.$draft->token)->assertNotFound();

    irNothingMoved();
});

it('the Livewire update that carries approve refuses a bearer on a session, and no deal is created', function () {
    [$judge, $draft, $bearer] = irOpenOrder();

    $html = $this->actingAs($judge)->get('/o/'.$draft->token)->assertOk()->getContent();
    preg_match('/wire:snapshot="([^"]+)"/', $html, $m);
    $payload = ['components' => [['snapshot' => html_entity_decode($m[1], ENT_QUOTES), 'updates' => new stdClass(), 'calls' => [['path' => '', 'method' => 'approve', 'params' => []]]]], '_token' => csrf_token()];
    $update = \Livewire\Mechanisms\HandleRequests\EndpointResolver::updatePath();

    $this->actingAs($judge)->withHeaders(['Authorization' => 'Bearer '.$bearer, 'X-Livewire' => 'true'])->postJson($update, $payload)->assertForbidden();
    irNothingMoved();

    // The same call without the bearer is the farmer approving, and it works.
    $this->flushHeaders()->actingAs($judge)->withHeaders(['X-Livewire' => 'true'])->postJson($update, $payload)->assertOk();
    expect(DB::table('escrow_deals')->count())->toBe(1);
});
