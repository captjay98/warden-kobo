<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * R19.9, design 18.2: fonts load only from the app itself. Deliberately nothing more: Livewire and Alpine need inline
 * styles and eval, so a stricter policy (style-src, script-src) would break the console.
 */
final class FontSrcSelf
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Content-Security-Policy', "font-src 'self'");

        return $response;
    }
}
