<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

use Laravel\Mcp\Request;
use RuntimeException;
use WardenKobo\Workspace\CurrentWorkspace;

/** Context for the stdio server: the workspace given at startup, origin `stdio`, and never a DraftGateway. */
final class StdioToolContextFactory implements ToolContextFactory
{
    public function make(Request $request): ToolContext
    {
        $workspaceId = CurrentWorkspace::id() ?? throw new RuntimeException('The stdio server was started without a workspace.');

        return new ToolContext($workspaceId, null, null, 'stdio', DraftOrigin::Stdio, 'stdio', null, 'warden');
    }
}
