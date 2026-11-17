<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DealStatusQuery;

/** `get_deal_status`: the state, the vendor's next step with its deadline, and whether a payment was blocked. */
final class GetDealStatus extends ReadTool
{
    protected string $name = 'get_deal_status';

    protected string $description = 'Where a deal is, what the vendor should do next and whether a payment was blocked.';

    public function fields(): array
    {
        return ['deal_ref' => Field::ref('The deal reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $status = DealStatusQuery::forRef($context->workspaceId, (string) $input['deal_ref'], 'seller', $context->member());

        return $status === null ? ToolResult::error('Not found.') : ToolResult::ok(['deal_ref' => $status['ref']] + $status);
    }
}
