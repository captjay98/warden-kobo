<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Models\DraftRecord;
use WardenKobo\Workspace\Workspace;

/**
 * An order link opened while signed out: a link into the live workspace goes to member sign-in, anything else to the judge's
 * sign-in as before. Nothing about the order is shown (the redirect is the same for a ref that does not exist).
 */
final class AccountFirst
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Sign in first.'], 401);
        }
        $byToken = $request->route('token') !== null;
        $key = (string) ($request->route('token') ?? $request->route('ref') ?? '');
        $draft = $key === '' ? null : DraftRecord::withoutGlobalScopes()->where($byToken ? 'token' : 'ref', $key)->first();
        $live = $draft !== null && Workspace::query()->whereKey($draft->workspace_id)->value('kind') === 'live';

        return redirect()->guest(route($live ? 'warden-kobo.member.signin' : 'warden-kobo.judge.login'));
    }
}
