<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Catalog\OrderRefusedException;
use App\Deals\OrderDrafting;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\Draft;

/** Shared by draft_order and revise_order: the declared fields, and the result both return. */
trait OrderShape
{
    /** @return array<string, Field> */
    protected function lineFields(): array
    {
        return [
            'lines' => Field::objects('Order lines: catalog_item_id from search_catalog and a quantity in bags. All lines must be from one feed mill.', ['catalog_item_id' => [1, 1_000_000_000], 'qty' => [1, 1000]], 20),
            'delivery_option' => Field::enum('How the feed is delivered.', ['standard']),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{item_id: int, qty: int}>
     */
    protected function orderLines(array $input): array
    {
        return array_map(fn (array $l): array => ['item_id' => $l['catalog_item_id'], 'qty' => $l['qty']], $input['lines']);
    }

    /**
     * @param  array{draft: Draft, order: array<string, mixed>, within_limit: bool, limit_minor: int}  $r
     */
    protected function orderResult(array $r): ToolResult
    {
        return ToolResult::ok([
            'order_ref' => (string) $r['draft']->ref,
            'approval_link' => url('/o/'.$r['draft']->token),
            'fingerprint' => Canonical::shortHash($r['draft']->payloadHash),
            'order_total' => NairaFormatter::forRole((int) $r['order']['total_minor']),
            'items' => NairaFormatter::forRole((int) $r['order']['items_minor']),
            'delivery' => NairaFormatter::forRole((int) $r['order']['delivery_minor']),
            'mill' => (string) $r['order']['supplier'],
            'within_limit' => $r['within_limit'],
            'limit' => NairaFormatter::forRole($r['limit_minor']),
            'catalog' => (string) $r['order']['catalog'],
        ], 'Only the farmer can approve this order. Give them the approval link.');
    }

    protected function refuse(OrderRefusedException $e): ToolResult
    {
        return ToolResult::error($e->getMessage());
    }

    protected function drafting(): OrderDrafting
    {
        return app(OrderDrafting::class);
    }
}
