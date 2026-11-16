<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Mcp\Http\Refusal;

/** Stage 4 (design 19.6), after auth:sanctum: the token must carry this app's agent ability. */
final class RequireAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();
        if ($user === null || ! method_exists($user, 'tokenCan') || ! $user->tokenCan($ability)) {
            return Refusal::respond($request, 'ability', 403, 'This token cannot use this server.');
        }

        return $next($request);
    }
}
