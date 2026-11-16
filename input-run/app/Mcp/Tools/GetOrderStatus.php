<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use App\Mcp\Tools\Concerns\ActsForFarmer;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DealStatusQuery;

/** `get_order_status`: where an order is, the farmer's next step with its deadline, and whether a payment was blocked. */
final class GetOrderStatus extends ReadTool
{
    use ActsForFarmer;

    protected string $name = 'get_order_status';

    protected string $description = 'Where an order is, what the farmer should do next and whether a payment was blocked.';

    public function fields(): array
    {
        return ['order_ref' => Field::ref('The order reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        if (! $this->mayOpen($context, (string) $input['order_ref'])) {
            return ToolResult::error('Not found.');
        }
        $status = DealStatusQuery::forRef($context->workspaceId, (string) $input['order_ref'], 'buyer');

        return $status === null ? ToolResult::error('Not found.') : ToolResult::ok(['order_ref' => $status['ref']] + $status);
    }
}
