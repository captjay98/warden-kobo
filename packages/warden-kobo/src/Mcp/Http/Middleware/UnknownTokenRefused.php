<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sits just before `auth:sanctum`. An unknown or revoked bearer token makes Sanctum throw; when the client sent no
 * JSON Accept header Laravel would then redirect to a `login` route the MCP door does not have (a 500). MCP never
 * redirects, so a request that does not already ask for JSON is marked as asking for it, and a failed token is a
 * plain 401. Clients that send `application/json` (every compliant MCP client) are left untouched.
 */
final class UnknownTokenRefused
{
    public function handle(Request $request, Closure $next): Response
    {
        $accept = (string) $request->headers->get('Accept', '');
        if (! str_contains($accept, 'json')) {
            $request->headers->set('Accept', $accept === '' ? 'application/json' : 'application/json, '.$accept);
        }

        return $next($request);
    }
}
