<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\DealApproval;
use App\Livewire\DispatchProof;
use App\Mcp\WaybillSafeServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 10B.6 (R20.19, R6.8): the vendor's AI drafts over the real MCP client, the buyer approves on screen, the account is
// swapped, the release is blocked, and verify_ledger still passes. The Playwright twin is e2e/mcp-waybill-safe.spec.ts.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

function e2eMcp(string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/waybill-safe', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        auth()->forgetGuards(); // a screen test's actingAs() user must not stand in for the bearer token
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function e2eJson(array $r): array
{
    return json_decode((string) $r['json']['result']['content'][0]['text'], true);
}

it('draft over MCP, approve on screen, swap the vendor account, release is blocked and the ledger still verifies', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $mcp = e2eMcp(ConnectionTokens::issue($judge, 'Kiro', WaybillSafeServer::ABILITY)['plain']);

    $draft = e2eJson($mcp->callTool('draft_deal_link', ['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo']));
    $token = basename($draft['link']);
    $ref = $draft['deal_ref'];
    expect(DB::table('kobo_entries')->count())->toBe(0);

    // The buyer opens the link: the page says the AI drafted it, then approves it in the UI.
    test()->actingAs($judge)->get('/d/'.$token)->assertOk()->assertSee('Drafted by your connected AI (Kiro)');
    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $token])->call('approve')->assertSee('is held');
    $entriesAfterApproval = DB::table('kobo_entries')->count();

    // The AI cannot cancel it any more.
    expect(json_encode($mcp->callTool('cancel_deal_link', ['deal_ref' => $ref])['json']))->toContain('already approved');

    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $ref])->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($judge)->test(ArrivalPanel::class, ['ref' => $ref])->call('logArrival');

    // The vendor's payout account is swapped after approval (the testing-only command does the same, see McpSwapCommandTest).
    PayoutAccounts::store($ws, "seller:ws{$ws}", 'Test Bank', '9999999999');
    $codes = app(Engine::class)->codes()->issue((int) DB::table('escrow_deals')->value('id'));
    Livewire::actingAs($judge)->test(CodeEntryPanel::class, ['ref' => $ref])->set('code', $codes['release'])->call('submit');

    $status = e2eJson($mcp->callTool('get_deal_status', ['deal_ref' => $ref]));
    $ledger = e2eJson($mcp->callTool('verify_ledger', ['ref' => $ref]));

    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution')
        ->and($status['state'])->toBe('disputed_pending_resolution')->and($status['payment_blocked'])->toBeTrue()
        ->and(DB::table('kobo_entries')->count())->toBe($entriesAfterApproval)
        ->and($ledger['ok'])->toBeTrue()
        ->and(collect($ledger['checks'])->every(fn ($c) => $c['ok']))->toBeTrue();
});
