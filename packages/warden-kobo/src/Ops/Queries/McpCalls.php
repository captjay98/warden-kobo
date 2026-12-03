<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Ops\OpsRedact;

/** The MCP audit log of the workspace, newest first, arguments and results re-redacted on read. */
final class McpCalls
{
    public const LIMIT = 50;

    /** @return list<array{at: string, origin: string, server: string, kind: string, name: string, outcome: string, arguments: string, result: string}> */
    public static function run(int $workspaceId): array
    {
        return DB::table('mcp_calls')->where('workspace_id', $workspaceId)->orderBy('id', 'desc')->limit(self::LIMIT)
            ->get(['created_at', 'origin', 'server', 'kind', 'name', 'outcome', 'arguments', 'result'])
            ->map(fn (object $r): array => [
                'at' => (string) $r->created_at, 'origin' => (string) $r->origin, 'server' => (string) $r->server, 'kind' => (string) $r->kind,
                'name' => (string) $r->name, 'outcome' => (string) $r->outcome,
                'arguments' => OpsRedact::json($r->arguments), 'result' => OpsRedact::json($r->result),
            ])->values()->all();
    }
}
