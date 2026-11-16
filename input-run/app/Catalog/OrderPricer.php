<?php

declare(strict_types=1);

namespace App\Catalog;

use Illuminate\Support\Facades\DB;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * The one place an order gets its prices (design 19.11). Item prices, the supplier and the delivery fee are always read
 * from the catalog tables by id; nothing the farmer, the agent or an MCP client sends can set a price or a supplier
 * (R15.8). `compare_offers`, `draft_order` and the chat all call this, so their totals cannot differ.
 */
final class OrderPricer
{
    /**
     * @param  list<array{item_id: int, qty: int}>  $lines
     * @return array{supplier_id: int, mill: string, party_ref: string, lines: list<array{item_id: int, name: string, qty: int, unit_price_minor: int, line_minor: int}>, items_minor: int, delivery_code: string, delivery_label: string, delivery_minor: int, total_minor: int, catalog: string}
     *
     * @throws OrderRefusedException
     */
    public function price(array $lines, string $deliveryCode): array
    {
        $label = (string) config('inputrun.catalog_label');
        if ($lines === []) {
            throw new OrderRefusedException('An order needs at least one line.');
        }
        $min = (int) config('inputrun.min_qty');
        $max = (int) config('inputrun.max_qty');
        $workspace = WorkspaceContext::id();
        $offered = LiveOffers::supplierIds((int) $workspace);
        $priced = [];
        $supplierId = null;
        $itemsMinor = 0;

        foreach ($lines as $line) {
            $qty = $line['qty'] ?? null;
            if (! is_int($qty) || $qty < $min || $qty > $max) {
                throw new OrderRefusedException('The quantity must be between '.$min.' and '.number_format($max).' bags.');
            }
            $item = DB::table('catalog_items as i')->join('suppliers as s', 's.id', '=', 'i.supplier_id')
                ->where('i.workspace_id', $workspace)->where('i.id', $line['item_id'] ?? 0)->where('s.allowlisted', true)
                ->first(['i.id', 'i.name', 'i.unit_price_minor', 's.id as supplier_id', 's.name as supplier', 's.party_ref']);
            if ($item !== null && $offered !== null && ! in_array((int) $item->supplier_id, $offered, true)) {
                $item = null; // a mill with no mill account or no accepted driver is not offered in the live workspace
            }
            if ($item === null) {
                throw new OrderRefusedException("That item is not in the {$label}.");
            }
            if ($supplierId !== null && $supplierId !== (int) $item->supplier_id) {
                throw new OrderRefusedException('An order can only use one feed mill. Make one order for each mill.');
            }
            $supplierId = (int) $item->supplier_id;
            $lineMinor = (int) $item->unit_price_minor * $qty;
            $itemsMinor += $lineMinor;
            $priced[] = ['item_id' => (int) $item->id, 'name' => (string) $item->name, 'qty' => $qty, 'unit_price_minor' => (int) $item->unit_price_minor, 'line_minor' => $lineMinor];
            $supplier = (string) $item->supplier;
            $partyRef = (string) $item->party_ref;
        }

        $delivery = DB::table('delivery_options')->where('workspace_id', $workspace)->where('supplier_id', $supplierId)->where('code', $deliveryCode)->first();
        if ($delivery === null) {
            throw new OrderRefusedException("That delivery option is not offered by {$supplier}.");
        }

        return [
            'supplier_id' => (int) $supplierId, 'mill' => $supplier, 'party_ref' => $partyRef, 'lines' => $priced,
            'items_minor' => $itemsMinor, 'delivery_code' => (string) $delivery->code, 'delivery_label' => (string) $delivery->label,
            'delivery_minor' => (int) $delivery->fee_minor, 'total_minor' => $itemsMinor + (int) $delivery->fee_minor, 'catalog' => $label,
        ];
    }
}
