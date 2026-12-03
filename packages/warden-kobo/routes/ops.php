<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\FontSrcSelf;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;
use WardenKobo\Ops\Http\Controllers\AssetsController;
use WardenKobo\Ops\Http\Controllers\EscrowsController;
use WardenKobo\Ops\Http\Controllers\ModuleController;
use WardenKobo\Ops\Http\Controllers\OverviewController;
use WardenKobo\Ops\Http\OpsAccessMiddleware;

// The shared operations panel, mounted once by the package. Access first (bearer refused, guest to sign-in, then the desk check).
Route::middleware(['web', FontSrcSelf::class, OpsAccessMiddleware::class, RefuseBearerOnApproval::class, WorkspaceFromSession::class, SweepOnRead::class])
    ->prefix('ops')->name('warden-kobo.ops.')->group(function () {
        Route::get('/', [OverviewController::class, 'show'])->name('overview');
        Route::post('verify', [OverviewController::class, 'verify'])->name('verify');
        Route::get('escrows', [EscrowsController::class, 'index'])->name('escrows');
        Route::get('escrows/{ref}', [EscrowsController::class, 'show'])->where('ref', '[A-Za-z0-9_-]+')->name('escrow');
        Route::get('m/{key}', [ModuleController::class, 'show'])->where('key', '[a-z0-9_-]+')->name('module');
        Route::get('assets/ops.css', [AssetsController::class, 'css'])->name('assets.css');
    });
