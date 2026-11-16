<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

Route::view('/', 'home')->name('home');

// Every order screen belongs to the signed-in judge's workspace (R16.1).
Route::middleware(WorkspaceFromSession::class)->group(function () {
    //
});
