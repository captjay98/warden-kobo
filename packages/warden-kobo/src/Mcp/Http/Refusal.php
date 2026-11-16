<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A refusal before a request reaches a tool (design 19.6, stages 1-5). It is logged with the stage, the reason and the token
 * id when known, never the body or the Authorization header. No tool ran, so no tool audit row is written; but when the
 * token is known (a refusal after authentication) one `refused` row is recorded so the judge's AI activity feed shows why.
 */
final class Refusal
{
    public static function respond(Request $request, string $stage, int $status, string $message): JsonResponse
    {
        $tokenId = null;
        $label = null;
        $user = $request->user();
        $workspaceId = $user !== null && isset($user->workspace_id) ? (int) $user->workspace_id : null;
        if ($user !== null && method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            $tokenId = is_object($token) && method_exists($token, 'getKey') ? $token->getKey() : null;
            $label = is_object($token) && isset($token->name) ? (string) $token->name : null;
        }
        Log::warning('mcp request refused', ['stage' => $stage, 'reason' => $message, 'status' => $status, 'token_id' => $tokenId, 'client_label' => $label, 'path' => $request->path()]);

        if ($workspaceId !== null) {
            DB::connection(config('warden-kobo.mcp.audit_connection'))->table('mcp_calls')->insert([
                'workspace_id' => $workspaceId, 'token_id' => $tokenId, 'origin' => 'mcp', 'server' => mb_substr($request->path(), 0, 40), 'kind' => 'tool',
                'name' => 'request', 'client_label' => mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $label), 0, 80),
                'arguments' => json_encode(new \stdClass()), 'result' => json_encode(['error' => $message]), 'outcome' => 'refused', 'error_code' => mb_substr($stage, 0, 40),
            ]);
        }

        return new JsonResponse(['error' => $message], $status);
    }
}
