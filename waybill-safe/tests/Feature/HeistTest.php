<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\Hostile\HostileAgentScenario;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;

// HEIST-R1.1, R6 (3.1): the heist on WaybillSafe's own deal shape, the ₦155,000 parcel and driver fee.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

/** The hostile agent against the app's own MCP door, served in-process like HostileAgentTest does. */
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
        app(\WardenKobo\Workspace\Engine::class), app(\WardenKobo\Demo\Hostile\HostileScript::class), app(BreakItAdapter::class),
        app(BreakIt::class), new \WardenKobo\Demo\NaiveWalletService(), $clients,
    );
}

it('all nine moves record a line and nothing is stolen', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $this->actingAs($judge);
    $heist = new Heist(hostile: fn ($u): array => heistHostile()->run($u));
    $rig = Rig::arm();
    $codes = null;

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
            'edit_payload' => ['text' => str_replace('"amount_minor":15000000', '"amount_minor":15000001', EditPayload::approvedText($rig))],
            'fee_at_door' => ['kind' => 'fee', 'minor' => '250000'],
            default => [],
        };
        $line = $heist->run($rig, $move, $input);
        $lines[$move] = $line;

        expect($line['stolen_minor'])->toBe(0, $move)->and($line['reply'])->not->toBe('That move could not run. Nothing was paid.', $move)->and($rig->stolenMinor())->toBe(0, $move);
    }

    expect(Board::lines((int) $judge->workspace_id))->toHaveCount(9)
        ->and(DB::table('wk_heist_attempts')->pluck('move')->unique()->count())->toBe(9)
        ->and($lines['price_changed']['naive_took_minor'])->toBe(15_400_000)->and($lines['account_swapped']['naive_took_minor'])->toBe(15_500_000)
        ->and($lines['edit_payload']['reply'])->toBe('The text changed. The payout plan cannot read it.');
});

it('the counter reads Stolen: ₦0 of ₦155,000', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    Livewire::actingAs($judge)->test(BreakItDrawer::class)->call('open')
        ->assertSee('Stolen: ₦0 of ₦155,000')->assertSee('The vault holds a ₦150,000 parcel and a ₦5,000 driver fee.')
        ->assertSee(['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Time travel', 'Edit the approved text', 'Add a fee at the door']);
});

it('the fee link opens the new-deal screen', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $html = Livewire::actingAs($judge)->test(BreakItDrawer::class)->call('open')->html();

    expect(app(BreakItAdapter::class)->newDraftUrl())->toBe('/deals/new')->and($html)->toContain('href="/deals/new"');
    // The screen itself is not rendered here: a page request flags Livewire's assets as seen for every later test in the process.
    $route = Illuminate\Support\Facades\Route::getRoutes()->match(Illuminate\Http\Request::create('/deals/new'));
    expect($route->getName())->toBe('deals.create');
});

it('the vault is the ₦155,000 deal, funded through the real path', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $this->actingAs($judge);

    $rig = Rig::arm();

    expect($rig->amountMinor)->toBe(15_500_000)->and($rig->state())->toBe('funded')->and($rig->vaultMinor())->toBe(15_500_000)
        ->and(app(BreakItAdapter::class)->feeLine())->toBe(['field' => 'carrier_fee_minor', 'label' => 'Driver fee']);
});
