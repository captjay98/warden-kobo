<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The `judge-mode` gate (R26.4, R26.5, design 20.9): the console, the demo endpoints, the Time Machine, Break It and the judge
 * token exist for judge and owner accounts only. Every other kind gets "not found". A signed-out visitor is sent to sign in.
 */
final class JudgeMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $request->expectsJson() ? response()->json(['message' => 'Sign in first.'], 401) : redirect()->guest(route('warden-kobo.judge.login'));
        }
        if (! in_array($user->kind ?? null, ['judge', 'owner'], true)) {
            throw new NotFoundHttpException('Not found.');
        }

        return $next($request);
    }
}
