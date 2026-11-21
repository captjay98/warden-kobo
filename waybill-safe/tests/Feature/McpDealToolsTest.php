<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Mcp\Tools\DraftDealLink;
use App\Mcp\Tools\ListParks;
use App\Mcp\Tools\QuoteDeal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Warden\DraftLimit;
use WardenKobo\Workspace\CurrentWorkspace;

// 10B.1 (R20.19, R20.5, R20.6): list_parks, quote_deal and draft_deal_link on the kit; same payload as the form.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkMcpContext(int $ws, bool $gateway = true, string $label = 'Kiro'): ToolContext
{
    $gw = $gateway ? DraftGateway::forWorkspace($ws, new WorkspaceClock(new SystemClock, 0), $label, null, 'mcp:0') : null;

    return new ToolContext($ws, null, null, 'mcp:waybill-safe', DraftOrigin::Mcp, $label, $gw, 'waybill-safe');
}

/** @return array<string, string> */
function wkMcpArgs(): array
{
    return ['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'];
}

function wkMcpTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select tablename from pg_tables where schemaname = current_schema() and tablename <> 'mcp_calls'") as $t) {
        $counts[$t->tablename] = DB::table($t->tablename)->count();
    }

    return $counts;
}

it('list_parks returns ids and names of the configured parks', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $result = (new ListParks)->invoke(wkMcpContext((int) $judge->workspace_id, false), []);

    expect($result->isError)->toBeFalse()
        ->and(collect($result->data['parks'])->pluck('id')->all())->toBe(array_keys(config('parks.list')))
        ->and($result->data['parks'][0])->toHaveKeys(['id', 'name', 'city']);
});

it('advertises the parks as an enum on the draft tool', function () {
    $fields = (new DraftDealLink)->fields();

    expect($fields['origin_park']->options)->toBe(array_keys(config('parks.list')))
        ->and($fields['destination_park']->options)->toBe(array_keys(config('parks.list')))
        ->and(array_keys($fields))->toBe(['item', 'price_naira', 'carrier_fee_naira', 'dispatch_hours', 'transit_hours', 'origin_park', 'destination_park']);
});

it('quote_deal gives buyer pays 155,000 and vendor receives 147,750 and writes no row anywhere', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $before = wkMcpTableCounts();

    $result = (new QuoteDeal)->invoke(wkMcpContext((int) $judge->workspace_id, false), ['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000']);

    expect($result->isError)->toBeFalse()
        ->and($result->data['buyer_pays'])->toBe('₦155,000')
        ->and($result->data['you_receive'])->toBe('₦147,750')
        ->and($result->data['platform_fee'])->toBe('₦2,250')
        ->and($result->data['summary'])->toContain('₦155,000')->toContain('₦147,750');
    $after = wkMcpTableCounts();
    expect($after)->toBe($before);
});

it('quote_deal keeps the odd-kobo fee: ₦150,001 gives a fee of ₦2,250.02', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $result = (new QuoteDeal)->invoke(wkMcpContext((int) $judge->workspace_id, false), ['item' => 'x', 'price_naira' => '150001', 'carrier_fee_naira' => '5000']);

    expect($result->data['platform_fee'])->toBe('₦2,250.02');
});

it('draft_deal_link returns the link, the fingerprint of the stored hash and the same hash as the form path', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;

    $result = (new DraftDealLink)->invoke(wkMcpContext($ws), wkMcpArgs());

    expect($result->isError)->toBeFalse();
    $row = DB::table('warden_drafts')->where('ref', $result->data['deal_ref'])->first();
    expect($row->origin)->toBe('mcp')->and($row->origin_label)->toBe('Kiro')
        ->and($result->data['link'])->toEndWith('/d/'.$row->token)
        ->and(str_replace([' ', '...'], '', $result->data['fingerprint']))->toBe(substr($row->payload_hash, 0, 8).substr($row->payload_hash, -8))
        ->and($result->data['buyer_pays'])->toBe('₦155,000')->and($result->data['you_receive'])->toBe('₦147,750');

    $form = app(DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], DraftOrigin::App);
    expect($form->payloadHash)->toBe($row->payload_hash);
});

it('refuses an extra payout_account field by name and writes no draft', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $result = (new DraftDealLink)->invoke(wkMcpContext((int) $judge->workspace_id), wkMcpArgs() + ['payout_account' => '0123456789']);

    expect($result->isError)->toBeTrue()->and($result->message)->toContain("Unknown field 'payout_account'")
        ->and(DB::table('warden_drafts')->count())->toBe(0);
});

it('refuses a JSON float for money and a park that is not on the list', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ctx = wkMcpContext((int) $judge->workspace_id);

    $float = (new DraftDealLink)->invoke($ctx, ['price_naira' => 150000.5] + wkMcpArgs());
    $park = (new DraftDealLink)->invoke($ctx, ['origin_park' => 'nowhere'] + wkMcpArgs());
    $same = (new DraftDealLink)->invoke($ctx, ['destination_park' => 'jibowu'] + wkMcpArgs());

    expect($float->isError)->toBeTrue()->and($float->message)->toContain('text')
        ->and($park->isError)->toBeTrue()
        ->and($same->isError)->toBeTrue()->and($same->message)->toContain('different')
        ->and(DB::table('warden_drafts')->count())->toBe(0);
});

it('the open-draft cap applies to the AI door', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ctx = wkMcpContext((int) $judge->workspace_id);
    $cap = DraftLimit::max();

    for ($i = 0; $i < $cap; $i++) {
        expect((new DraftDealLink)->invoke($ctx, wkMcpArgs())->isError)->toBeFalse();
    }
    $over = (new DraftDealLink)->invoke($ctx, wkMcpArgs());

    expect($over->isError)->toBeTrue()->and(DB::table('warden_drafts')->count())->toBe($cap);
});
