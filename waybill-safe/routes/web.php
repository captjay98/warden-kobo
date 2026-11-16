<?php

declare(strict_types=1);

use App\Http\Controllers\ProofPhotoController;
use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\CreateDeal;
use App\Livewire\ParcelArrived;
use App\Livewire\DispatchProof;
use App\Livewire\DealApproval;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

Route::view('/', 'home')->name('home');

// Every deal screen belongs to the signed-in judge's workspace (R16.1).
Route::middleware(WorkspaceFromSession::class)->group(function () {
    Route::get('/deals/new', CreateDeal::class)->name('deals.create');
    Route::get('/d/{token}', DealApproval::class)->name('deals.show');
    Route::get('/deals/{ref}/dispatch', DispatchProof::class)->name('deals.dispatch');
    Route::get('/deals/{ref}/arrival', ArrivalPanel::class)->name('deals.arrival');
    Route::get('/deals/{ref}/parcel', ParcelArrived::class)->name('deals.parcel');
    Route::get('/deals/{ref}/code', CodeEntryPanel::class)->name('deals.code');
    Route::get('/proofs/{proof}/photo', ProofPhotoController::class)->middleware('signed')->whereNumber('proof')->name('proofs.photo');
});
