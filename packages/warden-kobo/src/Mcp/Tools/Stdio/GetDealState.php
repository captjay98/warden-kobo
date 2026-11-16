<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools\Stdio;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DealStatusQuery;

/** `get_deal_state` on the read-only stdio server (9.2, 9B.11): state, next step and blocked payment, by ref. */
final class GetDealState extends ReadTool
{
    protected string $name = 'get_deal_state';

    protected string $description = 'The state of a deal by its reference, what happens next, and whether a payment was blocked.';

    public function fields(): array
    {
        return ['ref' => Field::ref('The deal reference.'), 'as_role' => Field::enum('Whose next step to show.', ['buyer', 'seller', 'carrier', 'origin', 'resolver'], false)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $status = DealStatusQuery::forRef($context->workspaceId, (string) $input['ref'], (string) ($input['as_role'] ?? 'buyer'));

        return $status === null ? ToolResult::error('Not found.') : ToolResult::ok($status);
    }
}
