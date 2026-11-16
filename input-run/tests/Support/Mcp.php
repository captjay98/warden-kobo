<?php

declare(strict_types=1);

namespace Tests\Support;

use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Gateway\DraftGateway;

/** Contexts for calling a tool directly, the way the MCP transport or the in-app agent does. */
final class Mcp
{
    public static function context(int $workspaceId, bool $gateway = true, string $label = 'Kiro', DraftOrigin $origin = DraftOrigin::Mcp): ToolContext
    {
        $gw = $gateway ? DraftGateway::forWorkspace($workspaceId, new WorkspaceClock(new SystemClock(), 0), $label, null, 'mcp:0') : null;

        return new ToolContext($workspaceId, null, null, 'mcp:input-run', $origin, $label, $gw, 'input-run');
    }
}
