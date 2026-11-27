<?php

declare(strict_types=1);

use App\Http\Controllers\GuestPreviewController;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\EdgeCache;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;
use WardenKobo\Livewire\Console;

// Static edge-cached landing (EDGE-R1, MG-R12): zero DB queries, no session cookie.
Route::view('/', 'landing')
    ->withoutMiddleware('web')
    ->middleware(EdgeCache::class.':300,86400')
    ->name('home');

// /about (MG-R12.1): the verified law citations and the CBN custody honesty. A normal web page.
Route::view('/about', 'about')->name('about');

// /l/{token} (MG-R12.1): the fast server-rendered guest preview a WhatsApp link opens. No
// session of its own — a guest reads the shared check and goes on into the app.
Route::get('/l/{token}', GuestPreviewController::class)
    ->withoutMiddleware('web')
    ->name('preview');

// The Judge Console (MG-R12.1, R16): the package's console component in MaiGida's own look,
// with the 9-move Heist and Connect Your Own AI on the drawer bar.
Route::get('/console', Console::class)
    ->middleware([RefuseBearerOnApproval::class, WorkspaceFromSession::class, SweepOnRead::class])
    ->name('console');
