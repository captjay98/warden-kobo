<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers every response carries (MG-R13): no MIME sniffing, no framing (clickjacking on the console and the shared
 * preview), no Referer (a `/l/{token}` handle in the address never leaves in a header), and fonts from this origin only.
 * A full script policy is not set here: the Livewire console needs inline scripts, and that gap is written down in
 * docs/notes/mai-gida-security.md.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', "font-src 'self'");
        }

        return $response;
    }
}
