<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\WardenKobo\Http\Middleware\FontSrcSelf::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A party whose role the transition table does not allow gets the normal not-allowed page, never a 500 (tour B2).
        $exceptions->map(\WardenKobo\Escrow\UnauthorizedActorException::class, fn (\WardenKobo\Escrow\UnauthorizedActorException $e) => new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('You are not allowed to do that on this deal.', $e));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
