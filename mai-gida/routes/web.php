<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\EdgeCache;

// Static edge-cached landing (EDGE-R1, MG-R12): zero DB queries, no session cookie.
Route::view('/', 'landing')
    ->withoutMiddleware('web')
    ->middleware(EdgeCache::class.':300,86400')
    ->name('home');
