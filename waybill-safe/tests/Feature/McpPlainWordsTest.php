<?php

declare(strict_types=1);

use App\Mcp\Tools\DraftDealLink;
use App\Mcp\Tools\ExplainDeal;
use App\Mcp\Tools\QuoteDeal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Judge;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Testing\PlainWordsConsistency;
use WardenKobo\Workspace\CurrentWorkspace;

// 10B.5 (R20.19, R19.6): the sentences the vendor's AI reads match the planner's legs. The fee is recomputed here by
// independent integer arithmetic (half-up), so a change to the planner's rounding turns this red.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wpCtx(int $ws, bool $gateway): ToolContext
{
    $gw = $gateway ? DraftGateway::forWorkspace($ws, new WorkspaceClock(new SystemClock(), 0), 'Kiro', null, 'mcp:0') : null;

    return new ToolContext($ws, null, null, 'mcp:waybill-safe', DraftOrigin::Mcp, 'Kiro', $gw, 'waybill-safe');
}

it('the language file agrees with the planner (the consistency test the tools lean on)', function () {
    expect(PlainWordsConsistency::violations())->toBe([]);
});

it('quote_deal and explain_deal match the legs for the reference deal and the odd-kobo case', function (string $price, int $item) {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $carrier = 500_000;
    $fee = intdiv($item * 150 + 5_000, 10_000);          // half-up, integers only
    $receive = $item - $fee;

    $quote = (new QuoteDeal())->invoke(wpCtx($ws, false), ['item' => 'x', 'price_naira' => $price, 'carrier_fee_naira' => '5000'])->data;
    $draft = (new DraftDealLink())->invoke(wpCtx($ws, true), ['item' => 'x', 'price_naira' => $price, 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'])->data;
    $explain = (new ExplainDeal())->invoke(wpCtx($ws, false), ['deal_ref' => $draft['deal_ref']])->data['outcomes'];

    expect($quote['buyer_pays'])->toBe(NairaFormatter::forRole($item + $carrier))
        ->and($quote['platform_fee'])->toBe(NairaFormatter::forRole($fee))
        ->and($quote['you_receive'])->toBe(NairaFormatter::forRole($receive))
        ->and($explain['release']['sentences'])->toContain('You receive '.NairaFormatter::forRole($receive))
        ->and($explain['release']['amounts'][0]['amount_naira'])->toBe(intdiv($receive, 100).'.'.str_pad((string) ($receive % 100), 2, '0', STR_PAD_LEFT))
        ->and($explain['not_returned']['sentences'])->toContain('You receive '.NairaFormatter::forRole($receive));
})->with([
    'reference ₦150,000' => ['150000', 15_000_000],
    'odd kobo ₦150,001' => ['150001', 15_000_100],
]);

it('the odd-kobo case really shows a fee of ₦2,250.02', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $quote = (new QuoteDeal())->invoke(wpCtx((int) $judge->workspace_id, false), ['item' => 'x', 'price_naira' => '150001', 'carrier_fee_naira' => '5000'])->data;

    expect($quote['platform_fee'])->toBe('₦2,250.02')->and($quote['you_receive'])->toBe('₦147,750.98');
});
