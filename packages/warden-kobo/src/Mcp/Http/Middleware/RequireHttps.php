<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Mcp\Http\Refusal;

/** Stage 1 (design 19.6): outside local and testing, a request that is not HTTPS is refused before anything is read. */
final class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isSecure() && ! app()->environment(['local', 'testing'])) {
            return Refusal::respond($request, 'https', 403, 'This endpoint only answers over HTTPS.');
        }

        return $next($request);
    }
}
