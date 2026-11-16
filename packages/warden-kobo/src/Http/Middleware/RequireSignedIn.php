<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Account pages: a signed-out visitor goes to member sign-in and comes back to the page afterwards. */
final class RequireSignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $request->expectsJson() ? response()->json(['message' => 'Sign in first.'], 401) : redirect()->guest(route('warden-kobo.member.signin'));
        }

        return $next($request);
    }
}
