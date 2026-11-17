<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For an app's approval route (design 19.5a, R20.25): approval is a person's act in their own browser session. A request
 * that also carries a bearer token (an AI's connection token) is refused, even when a valid session cookie rides along, so
 * a token plus the approval link can never be turned into an approval.
 */
final class RefuseBearerOnApproval
{
    public const MESSAGE = 'Your AI cannot approve, even with the link.';

    public function handle(Request $request, Closure $next): Response
    {
        // Bearer alone is not authenticated here (the session guard ignores it) and is sent to sign in; with a session as
        // well it is the AI riding on a person's session, which is refused.
        if ($request->bearerToken() !== null && $request->user() !== null) {
            $refusal = $request->expectsJson() || $request->isJson()
                ? response()->json(['message' => self::MESSAGE], 403)
                : response(self::MESSAGE, 403);

            // Thrown, not returned: Livewire runs this as persistent middleware on its update request and ignores any returned
            // response that is not a redirect, so only an exception stops the approve action there.
            throw new HttpResponseException($refusal);
        }

        return $next($request);
    }
}
