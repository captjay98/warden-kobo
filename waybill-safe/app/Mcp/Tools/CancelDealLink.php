<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DraftLookup;
use WardenKobo\Warden\DraftNotOpenException;

/** `cancel_deal_link`: cancels an open draft so its link stops working. Refused once the buyer has approved. */
final class CancelDealLink extends DraftTool
{
    protected string $name = 'cancel_deal_link';

    protected string $description = 'Cancel a drafted deal that nobody has approved yet. Safe to repeat.';

    public function fields(): array
    {
        return ['deal_ref' => Field::ref('The deal reference from draft_deal_link.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $draft = DraftLookup::byRef($context->workspaceId, (string) $input['deal_ref'], $context->member());
        if ($draft === null) {
            return ToolResult::error('Not found.');
        }
        try {
            $context->gateway()?->cancel($draft, $context->origin);
        } catch (DraftNotOpenException $e) {
            return ToolResult::error(match (true) {
                str_contains($e->getMessage(), 'approved') => 'This deal is already approved, so the link cannot be cancelled. Money may be held.',
                str_contains($e->getMessage(), 'expired') => 'This deal link has already expired.',
                default => 'This deal link is not open.',
            });
        }

        return ToolResult::ok(['deal_ref' => $draft->ref, 'state' => 'cancelled'], 'The deal link is cancelled. The buyer can no longer use it.');
    }
}
