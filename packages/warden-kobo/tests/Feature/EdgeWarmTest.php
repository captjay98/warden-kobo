<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use WardenKobo\Http\Middleware\EdgeCache;

// EDGE-R2.1, R2.2, design 1, EP3, EP4: the warm endpoint touches the database once and nothing else, and the edge cache header is exact.

it('warm runs only select 1', function () {
    $queries = [];
    DB::listen(function ($q) use (&$queries) {
        $queries[] = strtolower(trim($q->sql));
    });

    $this->get('/health/warm')->assertNoContent();

    expect($queries)->toBe(['select 1']);
});

it('warm returns 204 with s-maxage=120', function () {
    $response = $this->get('/health/warm');

    $response->assertNoContent();
    expect($response->headers->get('Cache-Control'))->toBe('public, s-maxage=120')
        ->and($response->getContent())->toBe('');
});

it('warm sets no cookie', function () {
    $response = $this->get('/health/warm', ['Cookie' => 'wk_session=abc']);

    expect($response->headers->getCookies())->toBe([])->and($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('EdgeCache sets exactly the given Cache-Control', function () {
    $mw = new EdgeCache();

    $one = $mw->handle(Request::create('/'), fn () => new Response('x'), '300', '86400');
    $two = $mw->handle(Request::create('/'), fn () => new Response('x'), '120');

    expect($one->headers->get('Cache-Control'))->toBe('public, s-maxage=300, stale-while-revalidate=86400')
        ->and($two->headers->get('Cache-Control'))->toBe('public, s-maxage=120');
});
