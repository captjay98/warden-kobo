<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Queries\DraftListQuery;
use WardenKobo\Warden\Canonical;

/** `list_my_deals`: the newest 20 deals of this workspace. No links: a link is a capability for the buyer. */
final class ListMyDeals extends ReadTool
{
    protected string $name = 'list_my_deals';

    protected string $description = 'The newest 20 deals in this workspace with their state.';

    public function fields(): array
    {
        return [];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $deals = [];
        foreach (DraftListQuery::forWorkspace($context->workspaceId, 20, $context->member()) as $row) {
            $deals[] = [
                'deal_ref' => $row['ref'],
                'item' => (string) ($row['payload']['item']['description'] ?? ''),
                'state' => $row['state'],
                'buyer_pays' => NairaFormatter::forRole((int) ($row['payload']['total_minor'] ?? 0)),
                'fingerprint' => Canonical::shortHash($row['hash']),
            ];
        }

        return ToolResult::ok(['deals' => $deals]);
    }
}
