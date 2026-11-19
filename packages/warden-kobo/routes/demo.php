<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Controllers\HeistTotalController;
use WardenKobo\Http\Controllers\ScriptController;
use WardenKobo\Http\DoubleReleaseController;
use WardenKobo\Http\Middleware\EdgeCache;
use WardenKobo\Http\Middleware\JudgeMode;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

// The Break It double release: a plain JSON endpoint for two parallel browser requests (design 9). Session and CSRF apply.
Route::middleware(['web', RefuseBearerOnApproval::class, WorkspaceFromSession::class, JudgeMode::class])->post('/api/demo/double-release', DoubleReleaseController::class)->name('warden-kobo.demo.double-release');

// The in-memory "Buyer's codes" store of the console (design 18.6). Served by the package so both apps load the same file.
Route::get('/wk/wk-codes.js', [ScriptController::class, 'codes'])->name('warden-kobo.js.codes');
Route::get('/wk/wk-token.js', [ScriptController::class, 'token'])->name('warden-kobo.js.token');

// The heist's aggregate counter (HEIST-R5.4): two integers, no session, no cookie, never cached.
Route::get('/wk/heist-total', HeistTotalController::class)->name('warden-kobo.heist.total');

// The warm-up call (EDGE-R2): no session, no cookie, one `select 1` to wake the database, 204, cached 120 s at the edge.
Route::get('/health/warm', function () {
    DB::select('select 1');

    return response()->noContent();
})->middleware(EdgeCache::class.':120')->name('warden-kobo.health.warm');
