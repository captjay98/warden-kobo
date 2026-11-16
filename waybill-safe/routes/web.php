<?php

declare(strict_types=1);

use App\Livewire\CreateDeal;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

Route::view('/', 'home')->name('home');

// Every deal screen belongs to the signed-in judge's workspace (R16.1).
Route::middleware(WorkspaceFromSession::class)->group(function () {
    Route::get('/deals/new', CreateDeal::class)->name('deals.create');
});
