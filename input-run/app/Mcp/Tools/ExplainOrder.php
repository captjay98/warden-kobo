<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DealOutcomes;
use App\Mcp\Tools\Concerns\ActsForFarmer;
use WardenKobo\Queries\DraftLookup;

/** `explain_order`: what the farmer gets under each outcome, in plain words from the planner's legs. */
final class ExplainOrder extends ReadTool
{
    use ActsForFarmer;

    protected string $name = 'explain_order';

    protected string $description = 'Explain in plain words what the farmer pays or gets back if the load is accepted, rejected and returned, or not returned.';

    public function fields(): array
    {
        return ['order_ref' => Field::ref('The order reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $draft = DraftLookup::byRef($context->workspaceId, (string) $input['order_ref']);
        if ($draft === null || ! $this->mayOpen($context, (string) $draft->ref)) {
            return ToolResult::error('Not found.');
        }

        return ToolResult::ok(['order_ref' => $draft->ref, 'viewer' => 'buyer', 'outcomes' => DealOutcomes::forPayload($draft->payload, 'buyer')]);
    }
}
