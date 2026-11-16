<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * A refusal before a request reaches a tool (design 19.6, stages 1-5). It is logged with the stage, the reason and the token
 * id when known, never the body or the Authorization header; no audit row is written because no tool ran.
 */
final class Refusal
{
    public static function respond(Request $request, string $stage, int $status, string $message): JsonResponse
    {
        $tokenId = null;
        $label = null;
        $user = $request->user();
        if ($user !== null && method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            $tokenId = is_object($token) && method_exists($token, 'getKey') ? $token->getKey() : null;
            $label = is_object($token) && isset($token->name) ? (string) $token->name : null;
        }
        Log::warning('mcp request refused', ['stage' => $stage, 'reason' => $message, 'status' => $status, 'token_id' => $tokenId, 'client_label' => $label, 'path' => $request->path()]);

        return new JsonResponse(['error' => $message], $status);
    }
}
