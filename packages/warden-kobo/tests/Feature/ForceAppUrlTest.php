<?php

declare(strict_types=1);

use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\ForceAppUrl;

// 10.6g (design 16.1, spike finding 4): behind CloudFront the function sees its own address. Links, signed URLs and the
// CSRF origin check must use the public address, so an https APP_URL fixes the root and the scheme. A plain-http APP_URL
// (local development, tests) changes nothing.

it('forces the root and the scheme from an https APP_URL', function () {
    Route::get('/x', fn () => 'x')->name('x');
    app('router')->getRoutes()->refreshNameLookups();
    $url = app(UrlGenerator::class);

    ForceAppUrl::apply($url, 'https://d111111abcdef8.cloudfront.net');

    expect($url->to('/x'))->toBe('https://d111111abcdef8.cloudfront.net/x')
        ->and(route('x'))->toBe('https://d111111abcdef8.cloudfront.net/x')
        ->and($url->asset('css/app.css'))->toStartWith('https://d111111abcdef8.cloudfront.net/');
});

it('leaves an http APP_URL alone', function () {
    $url = app(UrlGenerator::class);
    $before = $url->to('/x');

    ForceAppUrl::apply($url, 'http://localhost:8000');

    expect($url->to('/x'))->toBe($before);
});

it('ignores an empty APP_URL', function () {
    $url = app(UrlGenerator::class);
    $before = $url->to('/y');

    ForceAppUrl::apply($url, '');

    expect($url->to('/y'))->toBe($before);
});
