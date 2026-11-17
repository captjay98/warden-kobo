<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Mcp\WaybillSafeServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Livewire\AiActivity;
use WardenKobo\Livewire\ConnectAi;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 19.2 (R29.1-R29.5, R20.8): a member's own AI over the real HTTP MCP client. Draft-only like a judge's, on the member's own deals only.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

function maClient(string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/waybill-safe', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        auth()->forgetGuards();
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function maText(array $response): array
{
    return json_decode((string) ($response['json']['result']['content'][0]['text'] ?? '{}'), true) ?? [];
}

function maArgs(string $item = 'HP EliteBook'): array
{
    return ['item' => $item, 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'];
}

/** @return array{vendor: WkUser, token: string} a vendor member with an accepted driver, and their AI's token */
function maVendor(string $name = 'Vendor A'): array
{
    $vendor = Members::make($name);
    $driver = Members::make($name.' driver');
    Members::accept($vendor, $driver);

    return ['vendor' => $vendor, 'token' => ConnectionTokens::issue($vendor, $name.' AI', WaybillSafeServer::ABILITY)['plain']];
}

it('drafts for the member: member as proposer and seller, the default accepted driver as carrier, a buyer link, the same hash as the form (R29.5, R20.19)', function () {
    ['vendor' => $vendor, 'token' => $t] = maVendor();

    $out = maText(maClient($t)->callTool('draft_deal_link', maArgs()));
    $draft = DB::table('warden_drafts')->where('ref', $out['deal_ref'])->first();
    $roles = DB::table('deal_parties')->where('draft_id', $draft->id)->pluck('user_id', 'role')->all();

    expect($out['buyer_pays'])->toBe('₦155,000')->and($out['you_receive'])->toBe('₦147,750')
        ->and($draft->origin)->toBe('mcp')->and($draft->origin_label)->toBe('Vendor A AI')
        ->and($roles['proposer'])->toBe($vendor->id)->and($roles['seller'])->toBe($vendor->id)->and(array_keys($roles))->toBe(['proposer', 'seller', 'carrier'])
        ->and(DB::table('wk_invites')->where('draft_id', $draft->id)->where('kind', 'buyer_link')->count())->toBe(1)
        ->and($out['link'])->toEndWith('/d/'.$draft->token);

    // The form, for the same input, gives the same payload hash.
    CurrentWorkspace::set((int) $vendor->workspace_id);
    $form = app(DealDrafting::class)->draft(['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], DraftOrigin::App, null, null, $vendor);
    expect($form->payloadHash)->toBe($draft->payload_hash);
});

it('refuses plainly when the member has no accepted driver, and writes nothing (R29.5)', function () {
    $vendor = Members::make('Lonely');
    $t = ConnectionTokens::issue($vendor, 'AI', WaybillSafeServer::ABILITY)['plain'];

    $res = maClient($t)->callTool('draft_deal_link', maArgs());

    expect(json_encode($res['json']))->toContain('no accepted driver')
        ->and(DB::table('warden_drafts')->count())->toBe(0)->and(DB::table('deal_parties')->count())->toBe(0);
});

it('the AI cannot name a driver, a role, a party or an account: unknown fields are refused by name (R29.3)', function () {
    ['token' => $t] = maVendor();

    foreach (['driver', 'carrier', 'role', 'proposer', 'payout_account', 'invite', 'phone'] as $field) {
        $res = maClient($t)->callTool('draft_deal_link', maArgs() + [$field => '1']);
        expect(json_encode($res['json']))->toContain($field)->and(DB::table('warden_drafts')->count())->toBe(0);
    }
});

it('member A\'s token cannot see, explain, share, cancel or verify member B\'s deal: every tool says "Not found." (R29.2)', function () {
    ['token' => $ta] = maVendor('Vendor A');
    ['token' => $tb, 'vendor' => $b] = maVendor('Vendor B');
    $secret = 'Secret cargo of B';
    $ref = maText(maClient($tb)->callTool('draft_deal_link', maArgs($secret)))['deal_ref'];
    $btoken = (string) DB::table('warden_drafts')->where('ref', $ref)->value('token');
    $a = maClient($ta);

    $bodies = [];
    foreach ([
        ['get_deal_status', ['deal_ref' => $ref]], ['explain_deal', ['deal_ref' => $ref]], ['share_message', ['deal_ref' => $ref]],
        ['cancel_deal_link', ['deal_ref' => $ref]], ['verify_ledger', ['ref' => $ref]],
    ] as [$name, $args]) {
        $res = $a->callTool($name, $args);
        expect(json_encode($res['json']))->toContain('Not found.');
        $bodies[] = $res['body'];
    }
    $list = $a->callTool('list_my_deals', []);
    $bodies[] = $list['body'];
    $bodies[] = $a->readResource('waybillsafe://vendor-profile')['body'];
    $bodies[] = $a->readResource('waybillsafe://deal-rules')['body'];

    expect(maText($list)['deals'])->toBe([])
        ->and(DB::table('warden_drafts')->where('ref', $ref)->value('cancelled_at'))->toBeNull();
    foreach ($bodies as $body) {
        expect($body)->not->toContain($secret)->and($body)->not->toContain($btoken)->and($body)->not->toContain((string) $b->phone);
    }
    // B sees their own.
    expect(maText(maClient($tb)->callTool('list_my_deals', []))['deals'][0]['item'])->toBe($secret);
});

it('a member sees only deals they proposed, not a deal where they are only the driver (R29.2)', function () {
    ['vendor' => $vendor] = maVendor('Vendor A');
    $driver = WkUser::query()->find(DB::table('wk_carrier_links')->where('seller_user_id', $vendor->id)->value('carrier_user_id'));
    $tv = ConnectionTokens::issue($vendor, 'V', WaybillSafeServer::ABILITY)['plain'];
    $ref = maText(maClient($tv)->callTool('draft_deal_link', maArgs()))['deal_ref'];
    $td = ConnectionTokens::issue($driver, 'D', WaybillSafeServer::ABILITY)['plain'];

    expect(maText(maClient($td)->callTool('list_my_deals', []))['deals'])->toBe([])
        ->and(json_encode(maClient($td)->callTool('get_deal_status', ['deal_ref' => $ref])['json']))->toContain('Not found.');
});

it('a judge token cannot reach the live workspace and a member token cannot reach a judge sandbox (R29.2)', function () {
    ['token' => $tm] = maVendor();
    $mref = maText(maClient($tm)->callTool('draft_deal_link', maArgs('Member item')))['deal_ref'];
    $judge = Judge::make('Judge');
    $tj = ConnectionTokens::issue($judge, 'J', WaybillSafeServer::ABILITY)['plain'];
    $jref = maText(maClient($tj)->callTool('draft_deal_link', maArgs('Judge item')))['deal_ref'];

    // Each token finds only its own workspace's refs.
    expect(json_encode(maClient($tj)->callTool('get_deal_status', ['deal_ref' => $mref])['json']))->toContain('Not found.')
        ->and(json_encode(maClient($tm)->callTool('get_deal_status', ['deal_ref' => $jref])['json']))->toContain('Not found.')
        ->and(maText(maClient($tj)->callTool('list_my_deals', []))['deals'])->toHaveCount(1)
        ->and(maText(maClient($tm)->callTool('list_my_deals', []))['deals'])->toHaveCount(1);

    // And a row that crosses over is refused at the door, not served.
    DB::table('users')->where('id', $judge->id)->update(['workspace_id' => Workspace::live()->id]);
    expect(maClient($tj)->callTool('list_my_deals', [])['status'])->toBe(403);
});

it('refuses revoked and expired member tokens, and regenerating revokes the old one at once (R29.1)', function () {
    ['vendor' => $vendor, 'token' => $t] = maVendor();
    expect(maClient($t)->callTool('list_parks', [])['status'])->toBe(200);

    $new = ConnectionTokens::regenerate($vendor, 'AI', WaybillSafeServer::ABILITY)['plain'];
    expect(maClient($t)->callTool('list_parks', [])['status'])->toBe(401)->and(maClient($new)->callTool('list_parks', [])['status'])->toBe(200);

    DB::table('personal_access_tokens')->update(['expires_at' => now()->subMinute()]);
    expect(maClient($new)->callTool('list_parks', [])['status'])->toBe(401);

    $again = ConnectionTokens::issue($vendor, 'AI', WaybillSafeServer::ABILITY)['plain'];
    ConnectionTokens::revoke($vendor);
    expect(maClient($again)->callTool('list_parks', [])['status'])->toBe(401);
});

it('sends no CORS header, on a normal response or a preflight (R20.15)', function () {
    ['token' => $t] = maVendor();
    $res = maClient($t)->callTool('list_parks', []);
    $pre = test()->call('OPTIONS', '/mcp/waybill-safe', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST']);

    expect(array_filter(array_keys($res['headers']), fn ($h) => str_starts_with(strtolower($h), 'access-control-')))->toBe([])
        ->and(array_filter(array_keys($pre->headers->all()), fn ($h) => str_starts_with(strtolower($h), 'access-control-')))->toBe([]);
});

it('the open-draft cap is per member: A at the cap does not block B (R29.4)', function () {
    config()->set('warden-kobo.members.max_open_drafts', 2);
    ['token' => $ta] = maVendor('Vendor A');
    ['token' => $tb] = maVendor('Vendor B');

    maClient($ta)->callTool('draft_deal_link', maArgs());
    maClient($ta)->callTool('draft_deal_link', maArgs());
    $third = maClient($ta)->callTool('draft_deal_link', maArgs());
    $other = maText(maClient($tb)->callTool('draft_deal_link', maArgs()));

    expect(json_encode($third['json']))->toContain('limit of open deals')->and(DB::table('warden_drafts')->count())->toBe(3)
        ->and($other['deal_ref'])->toBeString();
});

it('the rate limit is per member and survives regenerating the token (R29.4)', function () {
    config()->set('warden-kobo.mcp.rate_per_minute', 3);
    ['vendor' => $vendor, 'token' => $t] = maVendor();
    $statuses = [];
    for ($i = 0; $i < 3; $i++) {
        $statuses[] = maClient($t)->callTool('list_parks', [])['status'];
    }
    $statuses[] = maClient(ConnectionTokens::regenerate($vendor, 'AI', WaybillSafeServer::ABILITY)['plain'])->callTool('list_parks', [])['status'];
    RateLimiter::clear('mcp:member:'.$vendor->id);

    expect($statuses)->toBe([200, 200, 200, 429]);
});

it('no tool can approve, execute, invite, accept, claim, nominate or revoke; a member\'s tool list is the reviewed list (R29.3)', function () {
    ['token' => $t] = maVendor();
    $names = array_column(maClient($t)->listTools()['json']['result']['tools'], 'name');

    expect($names)->toEqualCanonicalizing(WaybillSafeServer::REVIEWED_TOOLS);
    foreach ($names as $name) {
        expect($name)->not->toMatch('/approve|execute|invite|accept|claim|nominate|revoke|grant|party|pay|code/i');
    }
    foreach (['approve_deal', 'claim_buyer_link', 'invite_driver', 'accept_invite'] as $missing) {
        expect(json_encode(maClient($t)->callTool($missing, [])['json']))->toContain('error');
    }
});

it('a planted carrier invite and buyer link of another member never appear in a result or an audit row (R29.3, R20.8)', function () {
    ['token' => $ta] = maVendor('Vendor A');
    ['token' => $tb, 'vendor' => $b] = maVendor('Vendor B');
    $pending = Members::make('Pending driver');
    $inviteId = app(CarrierLinks::class)->invite($b, PhoneNumber::parse((string) $pending->phone));
    $bref = maText(maClient($tb)->callTool('draft_deal_link', maArgs('B item')))['deal_ref'];
    $btoken = (string) DB::table('warden_drafts')->where('ref', $bref)->value('token');
    $a = maClient($ta);

    $blobs = [];
    foreach ([['list_my_deals', []], ['get_deal_status', ['deal_ref' => $bref]], ['share_message', ['deal_ref' => $bref]], ['list_parks', []]] as [$n, $args]) {
        $blobs[] = $a->callTool($n, $args)['body'];
    }
    $blobs[] = $a->readResource('waybillsafe://vendor-profile')['body'];
    $blobs[] = (string) json_encode(DB::table('mcp_calls')->where('user_id', '!=', $b->id)->get());
    $mine = maText($a->callTool('draft_deal_link', maArgs('A item')));
    $mytoken = (string) DB::table('warden_drafts')->where('ref', $mine['deal_ref'])->value('token');

    foreach ($blobs as $blob) {
        expect($blob)->not->toContain($btoken)->and($blob)->not->toContain((string) $pending->phone)->and($blob)->not->toContain('"invite_id":'.$inviteId);
    }
    // The member's own link is cut to its last 4 characters in the audit row (R20.8).
    $audit = (string) json_encode(DB::table('mcp_calls')->where('name', 'draft_deal_link')->where('user_id', '!=', $b->id)->get());
    expect($audit)->not->toContain($mytoken);
});

it('the AI activity feed shows the member only their own calls (R29, R20.20)', function () {
    ['vendor' => $va, 'token' => $ta] = maVendor('Vendor A');
    ['vendor' => $vb, 'token' => $tb] = maVendor('Vendor B');
    maClient($ta)->callTool('quote_deal', ['item' => 'Alpha thing', 'price_naira' => '1000', 'carrier_fee_naira' => '100']);
    maClient($tb)->callTool('quote_deal', ['item' => 'Bravo thing', 'price_naira' => '2000', 'carrier_fee_naira' => '200']);
    CurrentWorkspace::set((int) $va->workspace_id);

    Livewire::actingAs($va)->test(AiActivity::class)->assertSee('Alpha thing')->assertDontSee('Bravo thing');
    Livewire::actingAs($vb)->test(AiActivity::class)->assertSee('Bravo thing')->assertDontSee('Alpha thing');
});

it('the member profile has the "Connect your own AI" entry and issues a 30-day token (R29.1)', function () {
    $vendor = Members::make('Vendor A');

    $page = $this->actingAs($vendor)->get('/profile');
    $page->assertOk()->assertSee('Connect your own AI')->assertSee('AI activity');
    CurrentWorkspace::set((int) $vendor->workspace_id);
    Livewire::actingAs($vendor)->test(ConnectAi::class)->call('generate');

    $expires = DB::table('personal_access_tokens')->where('tokenable_id', $vendor->id)->value('expires_at');
    expect(now()->diffInDays($expires, true))->toBeGreaterThan(29.5)->toBeLessThan(30.5);
});

it('the vendor-profile resource shows the member\'s own masked account and never the number (R29)', function () {
    ['token' => $t] = maVendor();
    $body = maClient($t)->readResource('waybillsafe://vendor-profile')['body'];

    expect($body)->toContain('fingerprint')->and($body)->not->toContain('No payout account is set for this vendor')
        ->and($body)->not->toContain('0123454417');
});
