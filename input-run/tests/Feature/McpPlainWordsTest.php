<?php

declare(strict_types=1);

use App\Mcp\Tools\CompareOffers;
use App\Mcp\Tools\DraftOrder;
use App\Mcp\Tools\ExplainOrder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Mcp;
use Tests\Support\Orders;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Testing\PlainWordsConsistency;
use WardenKobo\Workspace\CurrentWorkspace;

// 11B.5 (R20.17, R20.18, R19.6): what the farmer's AI reads matches the planner's legs. Amounts are recomputed here by
// independent integer arithmetic, so a change to the planner's return-fee rule turns this red.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('InputRun\'s language file agrees with the planner (the consistency test the tools lean on)', function () {
    expect(PlainWordsConsistency::violations())->toBe([]);
});

it('explain_order matches the legs for the reference order and for an odd-kobo item price', function (int $unitKobo, int $qty) {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $item = Orders::itemId();
    DB::table('catalog_items')->where('id', $item)->update(['unit_price_minor' => $unitKobo]);
    DB::table('farm_profiles')->where('workspace_id', $ws)->update(['limit_minor' => 90_000_000_000]);
    $delivery = 500_000;
    $itemsMinor = $unitKobo * $qty;
    $refund = $itemsMinor - $delivery;           // the return trip is paid from the item hold

    $draft = (new DraftOrder())->invoke(Mcp::context($ws), ['lines' => [['catalog_item_id' => $item, 'qty' => $qty]], 'delivery_option' => 'standard'])->data;
    $explain = (new ExplainOrder())->invoke(Mcp::context($ws, false), ['order_ref' => $draft['order_ref']])->data['outcomes'];

    expect($draft['order_total'])->toBe(NairaFormatter::forRole($itemsMinor + $delivery))
        ->and($explain['reject_returned']['sentences'])->toContain('You get '.NairaFormatter::forRole($refund).' back when it arrives there')
        ->and($explain['reject_returned']['amounts'][0]['amount_naira'])->toBe(intdiv($refund, 100).'.'.str_pad((string) ($refund % 100), 2, '0', STR_PAD_LEFT))
        ->and($explain['release']['sentences'])->toContain('You pay nothing more; the feed is yours');
})->with([
    'reference 10 x ₦18,200' => [1_820_000, 10],
    'odd kobo ₦150,001 for one bag' => [15_000_100, 1],
]);

it('compare_offers totals equal the totals the matching draft_order returns, across every mill', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;

    $offers = (new CompareOffers())->invoke(Mcp::context($ws, false), ['item_query' => 'layer feed', 'qty' => 7])->data['offers'];
    foreach ($offers as $offer) {
        $draft = (new DraftOrder())->invoke(Mcp::context($ws), ['lines' => [['catalog_item_id' => $offer['catalog_item_id'], 'qty' => 7]], 'delivery_option' => 'standard']);
        DB::table('warden_drafts')->update(['cancelled_at' => now()]);
        expect($draft->data['order_total'])->toBe($offer['order_total']);
    }
    expect($offers)->toHaveCount(3);
});
