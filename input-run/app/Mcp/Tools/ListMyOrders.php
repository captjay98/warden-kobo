<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\ActsForFarmer;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Queries\DraftListQuery;
use WardenKobo\Warden\Canonical;

/** `list_my_orders`: the newest 20 orders of this farm. No links: the approval link is for the farmer. */
final class ListMyOrders extends ReadTool
{
    use ActsForFarmer;

    protected string $name = 'list_my_orders';

    protected string $description = 'The newest 20 orders of this farm with their state.';

    public function fields(): array
    {
        return [];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $orders = [];
        $visible = $this->visibleRefs($context);
        foreach (DraftListQuery::forWorkspace($context->workspaceId, $visible === null ? 20 : 200) as $row) {
            if ($visible !== null && (! in_array($row['ref'], $visible, true) || count($orders) >= 20)) {
                continue;
            }
            $orders[] = [
                'order_ref' => $row['ref'], 'summary' => (string) ($row['payload']['item']['description'] ?? ''), 'state' => $row['state'],
                'order_total' => NairaFormatter::forRole((int) ($row['payload']['total_minor'] ?? 0)), 'fingerprint' => Canonical::shortHash($row['hash']),
                'catalog' => (string) config('inputrun.catalog_label'),
            ];
        }

        return ToolResult::ok(['orders' => $orders]);
    }
}
