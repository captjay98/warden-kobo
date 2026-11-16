<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Mcp\Http\Refusal;

/**
 * Stage 3 (design 19.6): only an `Authorization: Bearer` header authenticates. A token in the query string is refused
 * outright, and a session cookie is never read (no web middleware, `sanctum.stateful` is empty).
 */
final class BearerOnly
{
    private const QUERY_KEYS = ['token', 'access_token', 'api_token', 'bearer', 'auth'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::QUERY_KEYS as $key) {
            if ($request->query->has($key)) {
                return Refusal::respond($request, 'bearer', 401, 'Send the token in the Authorization header, never in the URL.');
            }
        }
        if (! preg_match('/^Bearer\s+\S+$/', (string) $request->headers->get('Authorization', ''))) {
            return Refusal::respond($request, 'bearer', 401, 'A bearer token is required.');
        }

        return $next($request);
    }
}
