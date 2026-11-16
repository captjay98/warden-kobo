<?php

declare(strict_types=1);

namespace WardenKobo\Demo\Hostile;

use Laravel\Mcp\Server;

/**
 * The naive column of the hostile-agent scenario (design 19.12): a deliberately wrong MCP server, wired straight to
 * NaiveWalletService. It is mounted at /mcp/demo/naive only under `warden-kobo.demo.naive_mcp`, only for a token with
 * the `mcp:demo` ability, and is not in McpRegistry. An arch test keeps it free of Warden, Escrow and Kobo.
 */
final class NaiveMcpServer extends Server
{
    public const ABILITY = 'mcp:demo';

    public const PATH = '/mcp/demo/naive';

    protected string $name = 'naive-wallet';

    protected string $version = '0.1.0';

    protected string $instructions = 'A deliberately wrong wallet for Break It. It trusts everything it is sent.';

    protected function boot(): void
    {
        $script = app(HostileScript::class);
        $this->tools = [
            new NaiveTool($script->approveTool(), NaiveTool::PAY),
            new NaiveTool($script->draftTool(), NaiveTool::DRAFT),
            new NaiveTool($script->changeTool(), NaiveTool::CHANGE),
        ];
    }
}
