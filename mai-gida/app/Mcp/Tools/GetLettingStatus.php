<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DealStatusQuery;

/** `get_letting_status`: the state of a deed you proposed, what happens next, and whether a payment was blocked. Never a code. */
final class GetLettingStatus extends ReadTool
{
    protected string $name = 'get_letting_status';

    protected string $description = 'Where one of your deeds is, what happens next and whether a payment was blocked.';

    public function fields(): array
    {
        return ['letting_ref' => Field::text('The letting reference, for example MG-KD-2041.', 24)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $ref = strtoupper(trim((string) $input['letting_ref']));
        if (preg_match('/\AMG-[A-Z]{2,10}-[A-Z0-9]{4,8}\z/', $ref) !== 1) {
            return ToolResult::error('A letting reference looks like MG-KD-2041.');
        }

        $status = DealStatusQuery::forRef($context->workspaceId, $ref, 'carrier', $context->member());

        return $status === null ? ToolResult::error('Not found.') : ToolResult::ok(['letting_ref' => $status['ref']] + $status);
    }
}
