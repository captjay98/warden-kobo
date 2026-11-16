<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Mcp\Http\Refusal;

/** Stage 2 (design 19.6): a body over `mcp.max_body_bytes` (default 16 KB) is refused before it is parsed. */
final class LimitBodySize
{
    public function handle(Request $request, Closure $next): Response
    {
        $max = (int) config('warden-kobo.mcp.max_body_bytes', 16384);
        $declared = (int) $request->headers->get('Content-Length', '0');
        if ($declared > $max || strlen((string) $request->getContent()) > $max) {
            return Refusal::respond($request, 'body_size', 413, "The request body is larger than {$max} bytes.");
        }

        return $next($request);
    }
}
