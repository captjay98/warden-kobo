<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * EDGE-R1.2, R2.2: sets exactly one public Cache-Control value for the CloudFront edge. `EdgeCache:300,86400` gives
 * "public, s-maxage=300, stale-while-revalidate=86400"; `EdgeCache:120` gives "public, s-maxage=120". Used on routes
 * that have no session, so no cookie is ever added to a cached response. These routes leave the `web` group, which carries
 * FontSrcSelf (R19.9), so the same font-src header is set here.
 */
final class EdgeCache
{
    public function handle(Request $request, Closure $next, string $sMaxAge, ?string $staleWhileRevalidate = null): Response
    {
        $response = $next($request);
        $value = 'public, s-maxage='.(int) $sMaxAge;
        if ($staleWhileRevalidate !== null) {
            $value .= ', stale-while-revalidate='.(int) $staleWhileRevalidate;
        }
        $response->headers->set('Cache-Control', $value);
        $response->headers->set('Content-Security-Policy', "font-src 'self'");

        return $response;
    }
}
