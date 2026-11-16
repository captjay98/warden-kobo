<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Catalog\CatalogQuery;
use App\Catalog\OrderPricer;
use App\Catalog\OrderRefusedException;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\NairaFormatter;

/** `compare_offers`: for each mill, the cheapest matching item, delivery and total, priced by the same OrderPricer draft_order uses. */
final class CompareOffers extends ReadTool
{
    protected string $name = 'compare_offers';

    protected string $description = 'Compare mills for a quantity: for each mill the cheapest matching item, the delivery and the total, cheapest first. All figures come from the Sample Feed Mill Catalog.';

    public function fields(): array
    {
        return ['item_query' => Field::text('What to buy, for example "layer feed".', 80), 'qty' => Field::integer('Number of bags.', 1, 1000)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $cheapest = [];
        foreach (CatalogQuery::search((string) $input['item_query']) as $item) {
            $cheapest[$item['supplier_id']] ??= $item; // search is ordered by unit price
        }
        $offers = [];
        foreach ($cheapest as $item) {
            try {
                $o = app(OrderPricer::class)->price([['item_id' => $item['item_id'], 'qty' => (int) $input['qty']]], 'standard');
            } catch (OrderRefusedException) {
                continue;
            }
            $offers[] = [
                'catalog_item_id' => $item['item_id'], 'mill' => $o['supplier'], 'item' => $item['name'], 'qty' => (int) $input['qty'],
                'unit_price' => NairaFormatter::forRole($item['unit_price_minor']), 'delivery' => NairaFormatter::forRole($o['delivery_minor']),
                'order_total' => NairaFormatter::forRole($o['total_minor']), 'order_total_minor' => $o['total_minor'], 'catalog' => $o['catalog'],
            ];
        }
        usort($offers, fn (array $a, array $b): int => $a['order_total_minor'] <=> $b['order_total_minor']);

        return ToolResult::ok(['catalog' => (string) config('inputrun.catalog_label'), 'offers' => $offers]);
    }
}
