<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// MaiGida v1 JSON API (MG-R10): domain endpoints added in Wave M1-M2.
Route::prefix('v1')->group(function (): void {
    Route::get('/ping', fn () => response()->json([
        'ok' => true,
        'data' => ['app' => 'mai-gida', 'version' => 'v1'],
        'meta' => ['workspace' => 'sandbox'],
    ]));
});
