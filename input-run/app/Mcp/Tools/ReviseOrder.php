<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Catalog\OrderRefusedException;
use App\Mcp\Tools\Concerns\ActsForFarmer;
use App\Mcp\Tools\Concerns\OrderShape;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Warden\DraftLimitException;

/** `revise_order`: replaces an open draft. The old draft is cancelled and its link can no longer be approved. */
final class ReviseOrder extends DraftTool
{
    use ActsForFarmer;
    use OrderShape;

    protected string $name = 'revise_order';

    protected string $description = 'Change an open order by replacing it with a new draft. The old approval link stops working. Refused once the farmer has approved.';

    public function fields(): array
    {
        return ['order_ref' => Field::ref('The order reference from draft_order.')] + $this->lineFields();
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        try {
            return $this->orderResult($this->drafting()->revise((string) $input['order_ref'], $this->orderLines($input), (string) $input['delivery_option'], $context->origin, $context->gateway(), $context->clientLabel, $context->tokenId, $this->farmer($context)));
        } catch (OrderRefusedException $e) {
            return $this->refuse($e);
        } catch (DraftLimitException) {
            return ToolResult::error('This farm already has the most open orders allowed.');
        }
    }
}
