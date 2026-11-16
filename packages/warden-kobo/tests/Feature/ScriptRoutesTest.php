<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Found by the first live deploy (10.6): `route:cache` serialises a closure with its paths resolved at build time, so a closure
// that serves a package file points at the build machine's directory and 404s on Lambda. Served by a controller instead.

it('serves the two scripts from a controller, never a closure', function (string $name, string $needle) {
    $route = Route::getRoutes()->getByName($name);

    expect($route)->not->toBeNull()
        ->and($route->getAction('uses'))->toBeString();
    $this->get($route->uri())->assertOk()->assertHeader('Content-Type', 'application/javascript')->assertSee($needle, false);
})->with([['warden-kobo.js.codes', 'wkCodes'], ['warden-kobo.js.token', 'wk']]);
