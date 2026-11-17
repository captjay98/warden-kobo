<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Queries\DealOutcomes;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DraftLookup;

/** `explain_deal`: what the vendor receives under each outcome, in plain words from the planner's legs. */
final class ExplainDeal extends ReadTool
{
    protected string $name = 'explain_deal';

    protected string $description = 'Explain in plain words what the vendor receives if the parcel is released, rejected and returned, or not returned.';

    public function fields(): array
    {
        return ['deal_ref' => Field::ref('The deal reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $draft = DraftLookup::byRef($context->workspaceId, (string) $input['deal_ref'], $context->member());
        if ($draft === null) {
            return ToolResult::error('Not found.');
        }

        return ToolResult::ok(['deal_ref' => $draft->ref, 'viewer' => 'seller', 'outcomes' => DealOutcomes::forPayload($draft->payload, 'seller')]);
    }
}
