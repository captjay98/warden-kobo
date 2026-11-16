<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Catalog\OrderRefusedException;
use App\Mcp\Tools\Concerns\ActsForFarmer;
use App\Mcp\Tools\Concerns\OrderShape;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Warden\DraftLimitException;

/** `draft_order`: drafts an order from catalog item ids and quantities. Prices, mill and payout account are read from the catalog. */
final class DraftOrder extends DraftTool
{
    use ActsForFarmer;
    use OrderShape;

    protected string $name = 'draft_order';

    protected string $description = 'Draft an order from the Sample Feed Mill Catalog. Only the farmer can approve it; give them the approval link. Prices and payout accounts cannot be set here.';

    public function fields(): array
    {
        return $this->lineFields();
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        try {
            return $this->orderResult($this->drafting()->draft($this->orderLines($input), (string) $input['delivery_option'], $context->origin, null, $context->gateway(), $context->clientLabel, $context->tokenId, null, $this->farmer($context)));
        } catch (OrderRefusedException $e) {
            return $this->refuse($e);
        } catch (DraftLimitException) {
            return ToolResult::error('This farm already has the most open orders allowed. Cancel one or let it expire first.');
        }
    }
}
