<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use RuntimeException;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Workspace\CurrentWorkspace;

/**
 * Builds a tool's context from the authenticated token (design 19.6): workspace from WorkspaceFromToken, the token's name as
 * the client label, and a DraftGateway bound to that workspace and token. The kind of tool decides whether it gets the gateway.
 */
final class TokenToolContextFactory implements ToolContextFactory
{
    public function make(Request $request): ToolContext
    {
        $user = $request->user() ?? throw new RuntimeException('An MCP tool ran without an authenticated token.');
        $workspaceId = CurrentWorkspace::id() ?? throw new RuntimeException('An MCP tool ran without a workspace.');
        $token = method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        $tokenId = is_object($token) && method_exists($token, 'getKey') ? (int) $token->getKey() : null;
        $label = is_object($token) && isset($token->name) ? (string) $token->name : 'MCP client';
        $abilities = is_object($token) && isset($token->abilities) && is_array($token->abilities) ? $token->abilities : [];
        $offset = (int) (DB::table('workspaces')->where('id', $workspaceId)->value('clock_offset_seconds') ?? 0);
        $clock = new WorkspaceClock(new SystemClock(), $offset);
        $gateway = DraftGateway::forWorkspace($workspaceId, $clock, $label, $tokenId, 'mcp:'.($tokenId ?? 0));

        $ability = (string) ($abilities[0] ?? '');

        // The server name is the ability without its prefix, so the audit row says which door was used.
        return new ToolContext($workspaceId, (int) $user->getAuthIdentifier(), $tokenId, $ability, DraftOrigin::Mcp, $label, $gateway, (string) preg_replace('/^mcp:/', '', $ability));
    }
}
