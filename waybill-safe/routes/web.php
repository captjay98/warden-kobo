<?php

declare(strict_types=1);

use App\Http\Controllers\ProofPhotoController;
use App\Http\Middleware\BuyerLink;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Livewire\DealsPage;
use App\Livewire\DriversPage;
use App\Livewire\MessagesPage;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\EdgeCache;
use WardenKobo\Http\Middleware\RequireSignedIn;
use WardenKobo\Livewire\Console;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

// The landing page (EDGE-R1): the same static page for everyone, with no session, cookie, CSRF or database work, so CloudFront can
// serve it from the edge. A signed-in visitor reaches My deals or the console by link (EDGE-R7.4).
Route::view('/about', 'about')->middleware('web')->name('about');

// withRouting() wraps this file in the `web` group (session, cookies, CSRF); the landing leaves it (EdgeCache sets the font-src header).
Route::view('/', 'home')->withoutMiddleware('web')->middleware(EdgeCache::class.':300,86400')->name('home');

// The buyer link: a member claims it, a judge opens it in the sandbox (R23). It handles its own sign-in redirect.
Route::get('/d/{token}', DealApproval::class)->middleware([RefuseBearerOnApproval::class, BuyerLink::class, WorkspaceFromSession::class, SweepOnRead::class])->name('deals.show');

// Deadlines that passed are applied before any of these renders (sweep-on-read, R27.1). Every deal screen belongs to the signed-in judge's workspace (R16.1).
// A member's own pages send a signed-out visitor to member sign-in.
Route::middleware([RequireSignedIn::class, \WardenKobo\Http\Middleware\JudgeToConsole::class, WorkspaceFromSession::class, SweepOnRead::class])->group(function () {
    Route::get('/deals', DealsPage::class)->name('deals.index');
    Route::get('/inbox', MessagesPage::class)->name('inbox');
    Route::get('/drivers', DriversPage::class)->name('drivers');
});

// A bearer token (an AI's) on top of a session is refused on every deal screen and, as persistent middleware, on the Livewire action (R20.25).
Route::middleware([RefuseBearerOnApproval::class, WorkspaceFromSession::class, SweepOnRead::class])->group(function () {

    Route::get('/console', Console::class)->name('console');
    Route::get('/deals/new', CreateDeal::class)->name('deals.create');
    Route::get('/deals/{ref}/pay', DealApproval::class)->name('deals.pay');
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
