<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\DoubleReleaseController;
use WardenKobo\Http\Middleware\JudgeMode;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

// The Break It double release: a plain JSON endpoint for two parallel browser requests (design 9). Session and CSRF apply.
Route::middleware(['web', RefuseBearerOnApproval::class, WorkspaceFromSession::class, JudgeMode::class])->post('/api/demo/double-release', DoubleReleaseController::class)->name('warden-kobo.demo.double-release');

// The in-memory "Buyer's codes" store of the console (design 18.6). Served by the package so both apps load the same file.
Route::get('/wk/wk-codes.js', fn () => response()->file(dirname(__DIR__).'/resources/js/wk-codes.js', ['Content-Type' => 'application/javascript']))->name('warden-kobo.js.codes');
Route::get('/wk/wk-token.js', fn () => response()->file(dirname(__DIR__).'/resources/js/wk-token.js', ['Content-Type' => 'application/javascript']))->name('warden-kobo.js.token');
