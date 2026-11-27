<?php

declare(strict_types=1);

use App\Mcp\MaiGidaServer;
use App\Models\Listing;
use App\Models\StateRulePack;
use App\Services\Listings\ListingService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Workspace\Workspace;

// M2.2 (MG-R8, design 7): the draft-only door at /mcp/mai-gida. Exactly six reviewed tools and one resource.

uses(RefreshDatabase::class);

const MG_GOLDEN = ['check_rent_quote', 'draft_letting', 'get_letting_status', 'list_my_lettings', 'list_state_rule_packs', 'verify_ledger'];

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();
    RateLimiter::clear('token:1');
    expect(StateRulePack::query()->count())->toBe(38);
});

function mcpMember(string $name, string $phone): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).uniqid().'@maigida.test', 'password' => 'x', 'kind' => 'member',
        'phone' => $phone, 'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

function mcpClient(?string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/mai-gida', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function mcpToken(WkUser $user, string $ability = 'mcp:mai-gida'): string
{
    return ConnectionTokens::issue($user, 'Kiro', $ability)['plain'];
}

/** A landlord with a confirmed payout account and one direct Kaduna listing. */
function mcpLandlordWithListing(): array
{
    $landlord = mcpMember('Landlord', '+23480100'.random_int(10000, 99999));
    app(PayoutAccountStore::class)->save($landlord, 'uba', '0123456789');
    // A deed with an agency fee needs the landlord's linked agent (LettingService::agentFor).
    $agent = mcpMember('Agent', '+23480200'.random_int(10000, 99999));
    app(PayoutAccountStore::class)->save($agent, 'gtbank', '0987654321');
    app(Invites::class)->acceptCarrier($agent, app(CarrierLinks::class)->invite($landlord, PhoneNumber::parse((string) $agent->phone)));
    $listing = app(ListingService::class)->create($landlord, [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B', 'bedrooms' => 2,
        'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 12_000_000, 'caution_minor' => 5_000_000,
        'photos_json' => ['a.jpg'],
    ]);

    return [$landlord, $listing];
}

function mcpText(array $reply): string
{
    return (string) ($reply['json']['result']['content'][0]['text'] ?? json_encode($reply['json']));
}

test('registered tool list matches reviewed allowlist', function (): void {
    $entry = McpRegistry::servers()['mai-gida'] ?? null;

    expect($entry)->not->toBeNull()->and($entry['class'])->toBe(MaiGidaServer::class);
    $names = $entry['tools'];
    sort($names);
    expect($names)->toBe(MG_GOLDEN)
        ->and(RegisteredToolsCheck::violations(MaiGidaServer::describeTools(), $entry['tools']))->toBe([]);
});

test('no approve/pay/code/account tool exists', function (): void {
    $denied = ['approve', 'execute', 'pay', 'payment', 'release', 'reject', 'dispute', 'resolve', 'dispatch', 'arrive', 'code', 'account', 'payout', 'time', 'clock', 'advance', 'break', 'naive', 'demo', 'fund', 'keys'];
    foreach (MG_GOLDEN as $name) {
        foreach (explode('_', $name) as $segment) {
            expect($denied)->not->toContain($segment, "tool {$name} names '{$segment}'");
        }
    }

    [$landlord] = mcpLandlordWithListing();
    $c = mcpClient(mcpToken($landlord));
    expect($c->initialize()['status'])->toBe(200);
    $names = array_column($c->listTools()['json']['result']['tools'], 'name');
    sort($names);
    expect($names)->toBe(MG_GOLDEN);
    foreach ($c->listTools()['json']['result']['tools'] as $tool) {
        $fields = array_keys((array) ($tool['inputSchema']['properties'] ?? []));
        expect(array_intersect($fields, ['payout_account', 'account_number', 'bank', 'approve', 'code', 'tenant_id']))->toBe([], "tool {$tool['name']} accepts a money destination or approval field");
    }

    expect(mcpClient(null)->listTools()['status'])->toBe(401);
    expect(mcpClient(mcpToken($landlord, 'mcp:other'))->listTools()['status'])->toBe(403);
});

test('extra payout_account field refused', function (): void {
    [$landlord, $listing] = mcpLandlordWithListing();
    $c = mcpClient(mcpToken($landlord));

    $reply = $c->callTool('draft_letting', [
        'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '120000',
        'payout_account' => '0123456789',
    ]);

    expect(json_encode($reply['json']))->toContain("Unknown field 'payout_account'");
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

test('draft_letting drafts through the gateway, refuses an over-cap fee and moves no money', function (): void {
    [$landlord, $listing] = mcpLandlordWithListing();
    $c = mcpClient(mcpToken($landlord));
    $ledgerBefore = [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count(), DB::table('escrow_deals')->count()];

    $over = $c->callTool('draft_letting', [
        'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '300000', 'legal_fee_naira' => '120000',
    ]);
    expect(mcpText($over))->toContain('cap')->and(DB::table('warden_drafts')->count())->toBe(0);

    $ok = json_decode(mcpText($c->callTool('draft_letting', [
        'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '120000',
    ])), true);

    expect($ok['letting_ref'])->toStartWith('MG-KD-')
        ->and($ok['fingerprint'])->toBeString()->not->toBe('')
        ->and($ok['link'])->toContain('/l/')
        ->and(DB::table('warden_drafts')->count())->toBe(1)
        ->and(DB::table('warden_drafts')->value('origin'))->toBe('mcp');
    expect([DB::table('kobo_entries')->count(), DB::table('escrow_events')->count(), DB::table('escrow_deals')->count()])->toBe($ledgerBefore);
    expect(DB::table('mcp_calls')->where('name', 'draft_letting')->count())->toBe(2);
});

test('workspace isolation enforced', function (): void {
    [$landlord, $listing] = mcpLandlordWithListing();
    $other = mcpMember('Other', '+2348019998877');
    $mine = mcpClient(mcpToken($landlord));
    $ref = json_decode(mcpText($mine->callTool('draft_letting', [
        'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '120000',
    ])), true)['letting_ref'];

    $status = mcpText($mine->callTool('get_letting_status', ['letting_ref' => $ref]));
    expect(json_decode($status, true)['state'] ?? $status)->toBe('drafted');

    $theirs = mcpClient(mcpToken($other));
    expect(mcpText($theirs->callTool('get_letting_status', ['letting_ref' => $ref])))->toContain('Not found');
    expect(mcpText($theirs->callTool('draft_letting', [
        'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '120000',
    ])))->toContain('Not found');
    expect(json_decode(mcpText($theirs->callTool('list_my_lettings', [])), true)['lettings'])->toBe([]);
});

test('check_rent_quote and list_state_rule_packs read without creating drafts', function (): void {
    [$landlord] = mcpLandlordWithListing();
    $c = mcpClient(mcpToken($landlord));

    $quote = json_decode(mcpText($c->callTool('check_rent_quote', [
        'raw_text' => 'Oga abeg, rent na N1,200,000 per year for 2 bedroom flat for Barnawa, Kaduna. Agency fee na 15%. Inspection fee na N20,000 before you see am.', 'jurisdiction' => 'KD',
    ])), true);
    expect($quote['verdict'])->toBe('flagged')->and($quote['blocked_fees_naira'])->toBeString();

    $packs = json_decode(mcpText($c->callTool('list_state_rule_packs', [])), true)['packs'];
    $kd = collect($packs)->firstWhere('state', 'KD');
    expect($kd['legal_status'])->toBe('platform_rule')->and(DB::table('warden_drafts')->count())->toBe(0);
});

test('no code or hash material appears in any tool output, resource or audit row', function (): void {
    [$landlord] = mcpLandlordWithListing();
    $c = mcpClient(mcpToken($landlord));

    $bodies = [
        mcpText($c->callTool('list_my_lettings', [])),
        mcpText($c->callTool('list_state_rule_packs', [])),
        mcpText($c->callTool('check_rent_quote', ['raw_text' => 'Rent na N1,200,000 per year in Kaduna', 'jurisdiction' => 'KD'])),
        json_encode($c->request('resources/list', new stdClass)['json']),
        json_encode($c->readResource('maigida://deal-rules')['json']),
    ];
    foreach ($bodies as $body) {
        expect($body)->not->toContain('release_code')->and($body)->not->toContain('reject_code')->and($body)->not->toContain('code_hash');
    }
    expect($bodies[1])->toContain('KD')->and($bodies[4])->toContain('Deal rules');
    expect(json_encode(DB::table('mcp_calls')->get()))->not->toContain('code_hash')->and(DB::table('mcp_calls')->count())->toBeGreaterThan(0);
});
