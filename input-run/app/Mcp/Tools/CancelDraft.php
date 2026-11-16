<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Catalog\OrderRefusedException;
use App\Deals\OrderDrafting;
use WardenKobo\Mcp\Context\ToolContext;
use App\Mcp\Tools\Concerns\ActsForFarmer;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** `cancel_draft`: cancels an open order so its link stops working. Safe to repeat; refused after approval. */
final class CancelDraft extends DraftTool
{
    use ActsForFarmer;

    protected string $name = 'cancel_draft';

    protected string $description = 'Cancel an open order that the farmer has not approved. Safe to repeat.';

    public function fields(): array
    {
        return ['order_ref' => Field::ref('The order reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        try {
            $draft = app(OrderDrafting::class)->cancel((string) $input['order_ref'], $context->origin, $context->gateway(), $this->farmer($context));
        } catch (OrderRefusedException $e) {
            return ToolResult::error($e->getMessage());
        }

        return ToolResult::ok(['order_ref' => $draft->ref, 'state' => 'cancelled'], 'The order is cancelled. The approval link no longer works.');
    }
}
