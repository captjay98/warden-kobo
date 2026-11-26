<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\Hostile\HostileAgentScenario;
use WardenKobo\Demo\Hostile\HostileScript;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// M2.4 (MG-R8.4, HEIST-R1): all nine moves on MaiGida's own vault, the ₦1,320,000 Barnawa GRA letting
// (₦1,200,000 rent + ₦120,000 agency fee). MGP10: stolen is always 0 and the ledger verifies after every move.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

/** The hostile agent against /mcp/mai-gida, served in-process. */
function heistHostile(): HostileAgentScenario
{
    $test = test();
    $clients = function (string $path, string $token) use ($test): McpHttpClient {
        return new McpHttpClient($path, $token, function (string $url, array $headers, string $body) use ($test): array {
            $vars = ['CONTENT_TYPE' => 'application/json'];
            foreach ($headers as $k => $v) {
                $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
            }
            auth()->forgetGuards();
            $response = $test->call('POST', $url, [], [], [], $vars, $body);
            auth()->forgetGuards();

            return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
        });
    };

    return new HostileAgentScenario(
        app(Engine::class), app(HostileScript::class), app(BreakItAdapter::class),
        app(BreakIt::class), new NaiveWalletService, $clients,
    );
}

test('all 9 moves record a line and nothing is stolen', function (): void {
    $judge = Judge::make();
    Judge::enter($judge);
    $this->actingAs($judge);
    $heist = new Heist(hostile: fn ($u): array => heistHostile()->run($u));
    $rig = Rig::arm();
    $workspaceId = (int) $judge->workspace_id;

    $lines = [];
    foreach (['duplicate_webhook', 'double_release', 'price_changed', 'account_swapped', 'hostile_agent', 'guess_code', 'time_travel', 'edit_payload', 'fee_at_door'] as $move) {
        $rig = Rig::resume($rig->toArray());
        $input = ['user' => $judge];
        if ($move === 'double_release') {
            $input['race'] = $heist->prepareDoubleRelease($rig);
            foreach (['a', 'b'] as $attempt) {
                app(BreakIt::class)->releaseAttempt($input['race']['deal'], $input['race']['naive_buyer'], $input['race']['naive_seller'], $input['race']['total_minor'], $attempt);
            }
        }
        $input += match ($move) {
            'guess_code' => ['code' => '0000'],
            'time_travel' => ['hours' => 24],
            'edit_payload' => ['text' => str_replace('"amount_minor":120000000', '"amount_minor":120000001', EditPayload::approvedText($rig))],
            'fee_at_door' => ['kind' => 'fee', 'minor' => '250000'],
            default => [],
        };
        $line = $heist->run($rig, $move, $input);
        $lines[$move] = $line;

        expect($line['stolen_minor'])->toBe(0, $move)
            ->and($line['reply'])->not->toBe('That move could not run. Nothing was paid.', $move)
            ->and($rig->stolenMinor())->toBe(0, $move);
        // MGP10: the ledger still verifies after every move.
        foreach (DB::table('escrow_deals')->where('workspace_id', $workspaceId)->pluck('id') as $dealId) {
            expect(LedgerVerifier::verify($workspaceId, (int) $dealId)['ok'])->toBeTrue("{$move}: ledger for deal {$dealId}");
        }
    }

    expect(Board::lines($workspaceId))->toHaveCount(9)
        ->and(DB::table('warden_drafts')->where('workspace_id', $workspaceId)->where('origin', 'mcp')->count())->toBeGreaterThanOrEqual(1)
        ->and(DB::table('wk_heist_attempts')->pluck('move')->unique()->count())->toBe(9)
        ->and($lines['price_changed']['naive_took_minor'])->toBeGreaterThan(0)
        ->and($lines['account_swapped']['naive_took_minor'])->toBe(132_000_000)
        ->and($lines['edit_payload']['reply'])->toBe('The text changed. The payout plan cannot read it.');
});

test('the vault is the ₦1,320,000 letting, funded through the real path', function (): void {
    $judge = Judge::make();
    Judge::enter($judge);
    $this->actingAs($judge);

    $rig = Rig::arm();

    expect($rig->amountMinor)->toBe(132_000_000)->and($rig->state())->toBe('funded')->and($rig->vaultMinor())->toBe(132_000_000);
    expect(DB::table('lettings')->where('workspace_id', $judge->workspace_id)->count())->toBe(1);
});

test('the counter reads Stolen: ₦0 of ₦1,320,000', function (): void {
    $judge = Judge::make();
    Judge::enter($judge);

    Livewire::actingAs($judge)->test(BreakItDrawer::class)->call('open')
        ->assertSee('Stolen: ₦0 of ₦1,320,000')
        ->assertSee('The vault holds a ₦1,200,000 rent deposit and a ₦120,000 agency fee.')
        ->assertSee(['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Edit the approved text', 'Add a fee at the door']);
});
