<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Server\Registrar;
use WardenKobo\Mcp\Context\StdioToolContextFactory;
use WardenKobo\Mcp\Context\ToolContextFactory;
use WardenKobo\Mcp\Servers\WardenStdioServer;
use WardenKobo\Workspace\CurrentWorkspace;

/**
 * `warden:mcp --workspace=<id>` (9.2, 9B.11): the read-only stdio MCP server for one workspace. Every query runs on the
 * `wk_mcp` role (SELECT only, read-only transactions); the audit rows are written through the application connection.
 */
final class StdioMcpCommand extends Command
{
    protected $signature = 'warden:mcp {--workspace= : The workspace this server may read}';

    protected $description = 'Run the read-only Warden + Kobo MCP server over stdio';

    public function handle(Registrar $registrar): int
    {
        // The option wins; otherwise WK_MCP_WORKSPACE, so .kiro/settings/mcp.json needs no literal id.
        $workspace = (int) ($this->option('workspace') ?: config('warden-kobo.mcp.stdio_workspace'));
        if ($workspace <= 0 || ! DB::table('workspaces')->where('id', $workspace)->exists()) {
            $this->error('Start the server with --workspace=<id> of an existing workspace.');

            return self::FAILURE;
        }

        $application = (string) config('database.default');
        config()->set('warden-kobo.mcp.audit_connection', $application);
        config()->set('database.default', (string) config('warden-kobo.mcp.readonly_connection', 'wk_mcp'));
        CurrentWorkspace::set($workspace);
        app()->instance(ToolContextFactory::class, new StdioToolContextFactory());

        $registrar->local('warden', WardenStdioServer::class);
        $server = $registrar->getLocalServer('warden');
        if ($server === null) {
            return self::FAILURE;
        }
        $server();

        return self::SUCCESS;
    }
}
