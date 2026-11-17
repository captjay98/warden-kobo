<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Mcp\Facades\Mcp;
use Livewire\Livewire;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\MemberTokenRefusedException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Livewire\AiActivity;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Livewire\ConnectAi;
use WardenKobo\Livewire\Console;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Mcp\Http\Pipeline;
use WardenKobo\Mcp\Tools\VerifyLedger;
use WardenKobo\Parties\Parties;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Queries\DraftListQuery;
use WardenKobo\Queries\DraftLookup;
use WardenKobo\Tests\Support\Mcp\CanaryTool;
use WardenKobo\Tests\Support\Mcp\EchoServer;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 19.1 (R29.1-R29.4, design 20.12): a member's own AI. The token is bound to the member; every query a tool makes sees only the
// drafts and deals the member proposed; the limits apply per member; the feed shows the member's own calls.

uses(DatabaseMigrations::class);

const WK_MEMBER_ABILITY = 'mcp:test-agent';

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    config()->set('warden-kobo.connect', ['path' => '/mcp/test', 'ability' => WK_MEMBER_ABILITY, 'server' => 'test-server', 'note' => '']);
    Mcp::web('/mcp/test', EchoServer::class)->middleware(Pipeline::for(WK_MEMBER_ABILITY));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
});
afterEach(fn () => CurrentWorkspace::clear());

function wkMemberClient(?string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/test', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function wkJudgeUser(string $name = 'Ada'): WkUser
{
    $ws = Workspace::create(['name' => $name]);

    return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
}

/** A member who proposed one open draft (the seller and proposer, as WaybillSafe's form records it). @return array{0: WkUser, 1: \WardenKobo\Warden\Draft} */
function wkProposer(string $name): array
{
    $seller = PartyWorld::member($name);
    $carrier = PartyWorld::member($name.' driver');
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, test()->clock);
    app(Parties::class)->add($draft, 'proposer', $seller);

    return [$seller, $draft];
}

it('a member token expires after the configured days, not at the end of judge access (R29.1)', function () {
    config()->set('warden-kobo.members.mcp_token_days', 30);
    $member = PartyWorld::member('Ngozi');

    $token = ConnectionTokens::issue($member, 'My AI', WK_MEMBER_ABILITY);

    $days = CarbonImmutable::now('UTC')->diffInDays($token['expires_at'], true);
    expect($days)->toBeGreaterThan(29.9)->toBeLessThan(30.1)
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $member->id)->value('abilities'))->toBe(json_encode([WK_MEMBER_ABILITY]));

    config()->set('warden-kobo.members.mcp_token_days', 7);
    $short = ConnectionTokens::regenerate($member, 'My AI', WK_MEMBER_ABILITY);
    expect(CarbonImmutable::now('UTC')->diffInDays($short['expires_at'], true))->toBeLessThan(7.1);
});

it('refuses a token for a member whose phone is not verified (R29.1)', function () {
    $member = PartyWorld::member('Unverified', verified: false);

    expect(fn () => ConnectionTokens::issue($member, 'My AI', WK_MEMBER_ABILITY))->toThrow(MemberTokenRefusedException::class)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);
});

it('a judge token is still bound to judge access, unchanged', function () {
    $judge = wkJudgeUser();

    expect(ConnectionTokens::issue($judge, 'J', WK_MEMBER_ABILITY)['expires_at']->year)->toBe(2099);
});

it('a member token reaches the live workspace and a judge token never does, even from a corrupt row (R29.2)', function () {
    $member = PartyWorld::member('Ngozi');
    $judge = wkJudgeUser();
    $tm = ConnectionTokens::issue($member, 'M', WK_MEMBER_ABILITY)['plain'];
    $tj = ConnectionTokens::issue($judge, 'J', WK_MEMBER_ABILITY)['plain'];

    expect(wkMemberClient($tm)->callTool('where_am_i', [])['status'])->toBe(200)
        ->and(wkMemberClient($tj)->callTool('where_am_i', [])['status'])->toBe(200);

    // A judge row that somehow sits in the live workspace, and a member row that sits in a judge sandbox: both refused at the door.
    DB::table('users')->where('id', $judge->id)->update(['workspace_id' => Workspace::live()->id]);
    DB::table('users')->where('id', $member->id)->update(['workspace_id' => $judge->workspace_id]);

    expect(wkMemberClient($tj)->callTool('where_am_i', [])['status'])->toBe(403)
        ->and(wkMemberClient($tm)->callTool('where_am_i', [])['status'])->toBe(403);
});

it('the rate limit is per member: regenerating the token does not reset it (R29.4)', function () {
    config()->set('warden-kobo.mcp.rate_per_minute', 3);
    $member = PartyWorld::member('Ngozi');
    $first = ConnectionTokens::issue($member, 'M', WK_MEMBER_ABILITY)['plain'];
    $statuses = [];
    for ($i = 0; $i < 3; $i++) {
        $statuses[] = wkMemberClient($first)->callTool('where_am_i', [])['status'];
    }
    $second = ConnectionTokens::regenerate($member, 'M', WK_MEMBER_ABILITY)['plain'];
    $statuses[] = wkMemberClient($second)->callTool('where_am_i', [])['status'];

    expect($statuses)->toBe([200, 200, 200, 429]);
    RateLimiter::clear('mcp:member:'.$member->id);
});

it('a tool sees only the drafts the member proposed; another member\'s ref is not found (R29.2)', function () {
    [$a, $da] = wkProposer('A');
    [$b, $db] = wkProposer('B');
    $ws = (int) $a->workspace_id;

    expect(DraftLookup::byRef($ws, (string) $da->ref, $a)?->id)->toBe($da->id)
        ->and(DraftLookup::byRef($ws, (string) $db->ref, $a))->toBeNull()
        ->and(DraftLookup::byRef($ws, (string) $da->ref, $b))->toBeNull()
        ->and(array_column(DraftListQuery::forWorkspace($ws, 20, $a), 'ref'))->toBe([(string) $da->ref])
        ->and(array_column(DraftListQuery::forWorkspace($ws, 20, $b), 'ref'))->toBe([(string) $db->ref])
        ->and(DealStatusQuery::forRef($ws, (string) $db->ref, 'seller', $a))->toBeNull()
        ->and(DealStatusQuery::forRef($ws, (string) $da->ref, 'seller', $a)['state'])->toBe('drafted');
});

it('a party who is not the proposer (the carrier, the buyer) does not see the draft through a token (R29.2)', function () {
    [$a, $da] = wkProposer('A');
    $driver = DB::table('deal_parties')->where('draft_id', $da->id)->where('role', 'carrier')->value('user_id');
    $driverUser = $driver === null ? PartyWorld::member('Driver') : WkUser::query()->findOrFail($driver);
    DB::table('deal_parties')->insert(['workspace_id' => $a->workspace_id, 'draft_id' => $da->id, 'role' => 'carrier', 'user_id' => $driverUser->id, 'created_at' => now()]);

    expect(DraftLookup::byRef((int) $a->workspace_id, (string) $da->ref, $driverUser))->toBeNull()
        ->and(DraftListQuery::forWorkspace((int) $a->workspace_id, 20, $driverUser))->toBe([]);
});

it('verify_ledger answers "Not found." for another member\'s ref and for the member\'s own draft it works (R29.2)', function () {
    [$a, $da] = wkProposer('A');
    [, $db] = wkProposer('B');
    CurrentWorkspace::set((int) $a->workspace_id);
    $ctx = new ToolContext((int) $a->workspace_id, $a->id, 1, WK_MEMBER_ABILITY, DraftOrigin::Mcp, 'My AI', null, 'test');

    $foreign = (new VerifyLedger())->invoke($ctx, ['ref' => (string) $db->ref]);
    $own = (new VerifyLedger())->invoke($ctx, ['ref' => (string) $da->ref]);

    expect($foreign->isError)->toBeTrue()->and($foreign->message)->toBe('Not found.')
        ->and($own->message)->toBe('')->and($own->isError)->toBeFalse();
});

it('the audit row carries the member, and the feed shows a member only their own calls (R29.1, R20.20)', function () {
    $a = PartyWorld::member('A');
    $b = PartyWorld::member('B');
    $call = function (WkUser $u, string $note, string $label) {
        (new CanaryTool())->invoke(new ToolContext((int) $u->workspace_id, $u->id, 1, WK_MEMBER_ABILITY, DraftOrigin::Mcp, $label, null, 'test'), ['note' => $note]);
    };
    $call($a, 'from-a', 'A Kiro');
    $call($b, 'from-b', 'B Claude');
    CurrentWorkspace::set((int) $a->workspace_id);

    expect(DB::table('mcp_calls')->where('client_label', 'A Kiro')->value('user_id'))->toBe($a->id);
    Livewire::actingAs($a)->test(AiActivity::class)->assertSee('A Kiro')->assertSee('from-a')->assertDontSee('B Claude')->assertDontSee('from-b');
    Livewire::actingAs($b)->test(AiActivity::class)->assertSee('B Claude')->assertDontSee('A Kiro');
});

it('a member generates, regenerates and revokes their one token from the panel; the plain token never enters the snapshot (R29.1)', function () {
    $member = PartyWorld::member('Ngozi');
    CurrentWorkspace::set((int) $member->workspace_id);

    $c = Livewire::actingAs($member)->test(ConnectAi::class)->set('name', 'My Claude')->call('generate');
    $plain = (string) data_get($c->effects, 'dispatches.0.params.token');
    expect($plain)->toMatch('/^\d+\|[A-Za-z0-9]{20,}$/')
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $member->id)->count())->toBe(1)
        ->and(json_encode($c->snapshot))->not->toContain(explode('|', $plain, 2)[1]);

    $c->call('regenerate');
    expect(DB::table('personal_access_tokens')->where('tokenable_id', $member->id)->count())->toBe(1);

    $c->call('revoke')->assertSee('revoked');
    expect(DB::table('personal_access_tokens')->where('tokenable_id', $member->id)->count())->toBe(0);
});

it('an unverified member cannot generate a token from the panel (R29.1)', function () {
    $member = PartyWorld::member('Unverified', verified: false);
    CurrentWorkspace::set((int) $member->workspace_id);

    Livewire::actingAs($member)->test(ConnectAi::class)->call('generate')->assertSee('Verify your phone');
    expect(DB::table('personal_access_tokens')->count())->toBe(0);
});

it('the judge-mode console and Break It still answer not found to a member (R26.9)', function () {
    $member = PartyWorld::member('Ngozi');
    CurrentWorkspace::set((int) $member->workspace_id);

    foreach ([Console::class, BreakItDrawer::class] as $component) {
        Livewire::actingAs($member)->test($component)->assertStatus(404);
    }
});
