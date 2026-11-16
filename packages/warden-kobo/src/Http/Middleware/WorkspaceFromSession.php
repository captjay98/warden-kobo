<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Workspace\CurrentWorkspace;

/** For the apps' web routes: the signed-in judge's or owner's workspace is the request's workspace (R16.1). */
final class WorkspaceFromSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspaceId = $request->user()?->workspace_id;
        if ($workspaceId === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sign in first.'], 401);
            }

            return redirect()->guest(route('warden-kobo.judge.login'));
        }
        $previous = CurrentWorkspace::id();
        CurrentWorkspace::set((int) $workspaceId);

        try {
            return $next($request);
        } finally {
            $previous === null ? CurrentWorkspace::clear() : CurrentWorkspace::set($previous);
        }
    }
}
