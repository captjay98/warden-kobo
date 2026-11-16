<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support\Mcp;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

final class WhereAmITool extends ReadTool
{
    protected string $name = 'where_am_i';

    protected string $description = 'Says which workspace the call ran in.';

    public function fields(): array
    {
        return ['note' => Field::text('Optional note.', 40, false)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        return ToolResult::ok(['workspace_id' => $context->workspaceId, 'client' => $context->clientLabel]);
    }
}
