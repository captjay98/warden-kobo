<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Audit;

use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\Context\ToolContext;

/**
 * Writes the append-only `mcp_calls` row (design 19.6). Called from a `finally`, so refused and crashed calls are recorded.
 * Arguments and result pass through the Redactor first; the Authorization header is never read here.
 */
final class McpAudit
{
    /**
     * @param  array<mixed>  $arguments
     * @param  array<mixed>|null  $result
     */
    public static function record(ToolContext $context, string $kind, string $name, array $arguments, ?array $result, string $outcome, ?string $errorCode, int $durationMs): void
    {
        // The stdio server reads through the read-only wk_mcp role; its audit rows go through the application connection.
        DB::connection(config('warden-kobo.mcp.audit_connection'))->table('mcp_calls')->insert([
            'workspace_id' => $context->workspaceId,
            'token_id' => $context->tokenId,
            'user_id' => $context->userId,
            'origin' => $context->origin->value === 'app' ? 'app_agent' : $context->origin->value,
            'server' => mb_substr($context->server, 0, 40),
            'kind' => $kind,
            'name' => mb_substr($name, 0, 80),
            'client_label' => mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $context->clientLabel), 0, 80),
            'arguments' => json_encode(Redactor::forStorage($arguments), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'result' => $result === null ? null : json_encode(Redactor::forStorage($result), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'outcome' => $outcome,
            'error_code' => $errorCode === null ? null : mb_substr($errorCode, 0, 40),
            'duration_ms' => max(0, $durationMs),
        ]);
    }
}
