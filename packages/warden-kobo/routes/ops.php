<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\FontSrcSelf;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;
use WardenKobo\Ops\Http\Controllers\AssetsController;
use WardenKobo\Ops\Http\Controllers\EscrowsController;
use WardenKobo\Ops\Http\Controllers\LedgerController;
use WardenKobo\Ops\Http\Controllers\ModuleController;
use WardenKobo\Ops\Http\Controllers\OverviewController;
use WardenKobo\Ops\Http\Controllers\PeopleController;
use WardenKobo\Ops\Http\Controllers\SystemController;
use WardenKobo\Ops\Http\Controllers\WardenController;
use WardenKobo\Ops\Http\OpsAccessMiddleware;

// The shared operations panel, mounted once by the package. Access first (bearer refused, guest to sign-in, then the desk check).
Route::middleware(['web', FontSrcSelf::class, OpsAccessMiddleware::class, RefuseBearerOnApproval::class, WorkspaceFromSession::class, SweepOnRead::class])
    ->prefix('ops')->name('warden-kobo.ops.')->group(function () {
        Route::get('/', [OverviewController::class, 'show'])->name('overview');
        Route::post('verify', [OverviewController::class, 'verify'])->name('verify');
        Route::get('escrows', [EscrowsController::class, 'index'])->name('escrows');
        Route::get('escrows/{ref}', [EscrowsController::class, 'show'])->where('ref', '[A-Za-z0-9_-]+')->name('escrow');
        Route::get('ledger', [LedgerController::class, 'index'])->name('ledger');
        Route::get('ledger/export.csv', [LedgerController::class, 'export'])->name('ledger.export');
        Route::get('warden', [WardenController::class, 'show'])->name('warden');
        Route::get('people', [PeopleController::class, 'index'])->name('people');
        // Desk access changes (give or take away the resolver desk), approved by the owner on 3 Dec 2026: the one web door beside the
        // owner artisan command, for an authenticated owner or resolver in their own workspace only, logged to the party log.
        // The steering text and the party boundary test say the same; this folder stays free of the party vocabulary.
        Route::post('people/access', [PeopleController::class, 'permit'])->name('people.permit');
        Route::post('people/access/{id}/withdraw', [PeopleController::class, 'withdraw'])->whereNumber('id')->name('people.withdraw');
        Route::get('system', [SystemController::class, 'show'])->name('system');
        Route::post('system/sweep', [SystemController::class, 'sweep'])->name('system.sweep');
        Route::get('m/{key}', [ModuleController::class, 'show'])->where('key', '[a-z0-9_-]+')->name('module');
        Route::get('assets/ops.css', [AssetsController::class, 'css'])->name('assets.css');
    });
