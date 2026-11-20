<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Member pages (My deals, inbox, drivers) belong to members. A judge who opens one by address goes to the console instead of a
 * bare "not found". It reads the signed-in account's kind only, never a role from the request, and touches page loads only.
 */
final class JudgeToConsole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire') && $request->user()?->kind === 'judge' && Route::has('console')) {
            return redirect()->route('console');
        }

        return $next($request);
    }
}
