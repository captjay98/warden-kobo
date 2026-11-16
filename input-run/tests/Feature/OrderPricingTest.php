<?php

declare(strict_types=1);

use App\Catalog\CatalogQuery;
use App\Catalog\OrderPricer;
use App\Catalog\OrderRefusedException;
use App\Deals\OrderDrafting;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Workspace\CurrentWorkspace;

// 11B.1 (R20.17): OrderPricer and OrderDrafting. 10 × ₦18,200 + ₦5,000 = ₦187,000; the limit refuses in plain words.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function irItem(string $supplier, string $like = 'layer feed'): int
{
    return (int) collect(CatalogQuery::search($like))->firstWhere('supplier', $supplier)['item_id'];
}

it('prices 10 bags of the reference layer feed at 18,200,000 kobo plus 500,000 delivery = 18,700,000', function () {
    Judge::enter(Judge::make());

    $order = app(OrderPricer::class)->price([['item_id' => irItem('Kano Feed Mill'), 'qty' => 10]], 'standard');

    expect($order['items_minor'])->toBe(18_200_000)->and($order['delivery_minor'])->toBe(500_000)->and($order['total_minor'])->toBe(18_700_000)
        ->and($order['supplier'])->toBe('Kano Feed Mill')->and($order['lines'][0])->toMatchArray(['qty' => 10, 'unit_price_minor' => 1_820_000, 'line_minor' => 18_200_000])
        ->and($order['catalog'])->toBe('Sample Feed Mill Catalog');
});

it('refuses mixed suppliers, unknown items, a bad quantity and an unknown delivery option', function (array $lines, string $delivery, string $message) {
    Judge::enter(Judge::make());
    $kano = irItem('Kano Feed Mill');
    $ibadan = irItem('Ibadan Agro Feeds');
    $lines = array_map(fn (array $l) => ['item_id' => ['kano' => $kano, 'ibadan' => $ibadan, 'ghost' => 999_999][$l['item_id']], 'qty' => $l['qty']], $lines);

    expect(fn () => app(OrderPricer::class)->price($lines, $delivery))->toThrow(OrderRefusedException::class, $message);
})->with([
    'mixed suppliers' => [[['item_id' => 'kano', 'qty' => 1], ['item_id' => 'ibadan', 'qty' => 1]], 'standard', 'one feed mill'],
    'unknown item' => [[['item_id' => 'ghost', 'qty' => 1]], 'standard', 'not in the Sample Feed Mill Catalog'],
    'zero quantity' => [[['item_id' => 'kano', 'qty' => 0]], 'standard', 'between 1 and 1,000'],
    'too many' => [[['item_id' => 'kano', 'qty' => 1001]], 'standard', 'between 1 and 1,000'],
    'no lines' => [[], 'standard', 'at least one'],
    'unknown delivery' => [[['item_id' => 'kano', 'qty' => 1]], 'drone', 'delivery option'],
]);

it('another judge\'s catalog item is not found', function () {
    $a = Judge::make('A');
    $b = Judge::make('B');
    Judge::enter($a);
    $theirs = (int) DB::table('catalog_items')->where('workspace_id', $b->workspace_id)->value('id');

    expect(fn () => app(OrderPricer::class)->price([['item_id' => $theirs, 'qty' => 1]], 'standard'))->toThrow(OrderRefusedException::class, 'not in the Sample Feed Mill Catalog');
});

it('drafts an order within the limit: payload, request row with the cap, fingerprint of the real accounts', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;

    $result = app(OrderDrafting::class)->draft([['item_id' => irItem('Kano Feed Mill'), 'qty' => 10]], 'standard', DraftOrigin::App, 'Please buy 10 bags');

    $payload = $result['draft']->payload;
    expect($payload['total_minor'])->toBe(18_700_000)->and($payload['platform_fee_minor'])->toBe(0)->and($payload['fee_bps'])->toBe(0)
        ->and($payload['item']['amount_minor'])->toBe(18_200_000)->and($payload['carrier_fee_minor'])->toBe(500_000)
        ->and($payload['parties']['approver'])->toBe("farmer:ws{$ws}")
        ->and($payload['extras']['catalog'])->toBe('Sample Feed Mill Catalog')
        ->and($payload['payout_accounts']['seller'])->toStartWith('pa_')
        ->and($result['within_limit'])->toBeTrue();
    $request = DB::table('order_requests')->first();
    expect((int) $request->budget_cap_minor)->toBe(19_000_000)->and($request->draft_ref)->toBe($result['draft']->ref)
        ->and((int) $payload['extras']['request_id'])->toBe((int) $request->id);
});

it('over the limit gives a plain refusal and creates nothing', function () {
    Judge::enter(Judge::make());

    expect(fn () => app(OrderDrafting::class)->draft([['item_id' => irItem('Kano Feed Mill'), 'qty' => 11]], 'standard', DraftOrigin::App))
        ->toThrow(OrderRefusedException::class, 'over your limit of ₦190,000');

    expect(DB::table('warden_drafts')->count())->toBe(0)->and(DB::table('order_requests')->count())->toBe(0);
});
