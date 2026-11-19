<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Route;
use WardenKobo\Heist\Totals;

// HEIST-R5.4, R5.5, design 6: the public aggregate, two integers and nothing else, no session.

uses(DatabaseMigrations::class);

it('returns tried and stolen_minor only', function () {
    Totals::add(7, 4_200);

    $response = $this->getJson('/wk/heist-total');

    $response->assertOk()->assertExactJson(['tried' => 7, 'stolen_minor' => 4_200])->assertHeader('Content-Type', 'application/json');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('sets no cookie', function () {
    $response = $this->get('/wk/heist-total');

    expect($response->headers->getCookies())->toBe([])->and($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('an unknown key is not echoed', function () {
    $response = $this->getJson('/wk/heist-total?tried=999&workspace=3&x=%3Cscript%3E');

    $response->assertOk()->assertExactJson(['tried' => 0, 'stolen_minor' => 0]);
    expect($response->getContent())->not->toContain('script')->and($response->getContent())->not->toContain('999');
});

it('is a controller route that needs no session or sign in', function () {
    $route = Route::getRoutes()->getByName('warden-kobo.heist.total');

    expect($route)->not->toBeNull()->and($route->getAction('uses'))->toBeString()->and($route->gatherMiddleware())->not->toContain('web')
        ->and($route->methods())->not->toContain('POST');
});
