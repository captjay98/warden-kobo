<?php

declare(strict_types=1);

use App\Http\Controllers\ProofPhotoController;
use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\CreateDeal;
use App\Livewire\OriginReturn;
use App\Livewire\ParcelArrived;
use App\Livewire\ResolverPanel;
use App\Livewire\SellerCollection;
use App\Livewire\DispatchProof;
use App\Livewire\DealApproval;
use App\Livewire\DealTracking;
use Illuminate\Support\Facades\Route;
use WardenKobo\Livewire\Console;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

Route::view('/', 'home')->name('home');

// Deadlines that passed are applied before any of these renders (sweep-on-read, R27.1). Every deal screen belongs to the signed-in judge's workspace (R16.1).
Route::middleware([WorkspaceFromSession::class, SweepOnRead::class])->group(function () {
    Route::get('/console', Console::class)->name('console');
    Route::get('/deals/new', CreateDeal::class)->name('deals.create');
    Route::get('/d/{token}', DealApproval::class)->name('deals.show');
    Route::get('/deals/{ref}/dispatch', DispatchProof::class)->name('deals.dispatch');
    Route::get('/deals/{ref}/arrival', ArrivalPanel::class)->name('deals.arrival');
    Route::get('/deals/{ref}/parcel', ParcelArrived::class)->name('deals.parcel');
    Route::get('/deals/{ref}/code', CodeEntryPanel::class)->name('deals.code');
    Route::get('/deals/{ref}/return', OriginReturn::class)->name('deals.return');
    Route::get('/deals/{ref}/collect', SellerCollection::class)->name('deals.collect');
    Route::get('/deals/{ref}/resolve', ResolverPanel::class)->name('deals.resolve');
    Route::get('/deals/{ref}', DealTracking::class)->name('deals.track');
    Route::get('/proofs/{proof}/photo', ProofPhotoController::class)->middleware('signed')->whereNumber('proof')->name('proofs.photo');
});
