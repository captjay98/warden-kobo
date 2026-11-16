<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stage 7 (design 19.6): no browser on another origin may call the MCP door. A preflight gets no CORS grant, and no response
 * ever carries an Access-Control-Allow-* header, whatever another layer added.
 */
final class NoCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $request->isMethod('OPTIONS') ? new Response('', 405, ['Allow' => 'POST']) : $next($request);
        foreach (array_keys($response->headers->all()) as $name) {
            if (str_starts_with(strtolower((string) $name), 'access-control-allow-')) {
                $response->headers->remove((string) $name);
            }
        }

        return $response;
    }
}
