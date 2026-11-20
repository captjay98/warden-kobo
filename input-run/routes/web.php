<?php

declare(strict_types=1);

use App\Livewire\AgentChat;
use App\Livewire\ArbiterPanel;
use App\Livewire\DepotReturn;
use App\Livewire\FarmGate;
use App\Livewire\HaulageCode;
use App\Livewire\HaulageJob;
use App\Livewire\MillCollection;
use App\Livewire\MillDispatch;
use App\Livewire\OrderApproval;
use App\Livewire\OrderTracking;
use App\Http\Controllers\ProofPhotoController;
use App\Http\Middleware\AccountFirst;
use App\Livewire\DriversPage;
use App\Livewire\MessagesPage;
use App\Livewire\OrdersPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\EdgeCache;
use WardenKobo\Http\Middleware\RequireSignedIn;
use WardenKobo\Livewire\Console;
use WardenKobo\Http\Middleware\RefuseBearerOnApproval;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Http\Middleware\WorkspaceFromSession;

// The landing page (EDGE-R1): the same static page for everyone, with no session, cookie, CSRF or database work, so CloudFront can
// serve it from the edge. A signed-in visitor reaches My deals or the console by link (EDGE-R7.4).
Route::view('/about', 'about')->middleware('web')->name('about');

// withRouting() wraps this file in the `web` group (session, cookies, CSRF); the landing leaves it (EdgeCache sets the font-src header).
Route::view('/', 'home')->withoutMiddleware('web')->middleware(EdgeCache::class.':300,86400')->name('home');

// A member's own pages send a signed-out visitor to member sign-in.
Route::middleware([RequireSignedIn::class, \WardenKobo\Http\Middleware\JudgeToConsole::class, WorkspaceFromSession::class, SweepOnRead::class])->group(function () {
    Route::get('/orders', OrdersPage::class)->name('orders.index');
    Route::get('/inbox', MessagesPage::class)->name('inbox');
    Route::get('/drivers', DriversPage::class)->name('drivers');
});

// Deadlines that passed are applied before any of these renders (sweep-on-read, R27.1). Every order screen belongs to the signed-in judge's workspace (R16.1). The approval link needs the farmer's session
// too (R20.25): a visitor who is not signed in is sent to sign in and comes back here.
Route::middleware([RefuseBearerOnApproval::class, AccountFirst::class, WorkspaceFromSession::class, SweepOnRead::class])->group(function () {
    Route::get('/console', Console::class)->name('console');
    Route::get('/chat', AgentChat::class)->name('chat');
    Route::get('/o/{token}', OrderApproval::class)->name('orders.show');
    Route::get('/orders/{ref}/pay', OrderApproval::class)->name('orders.pay');
    Route::get('/orders/{ref}/dispatch', MillDispatch::class)->name('orders.dispatch');
    Route::get('/orders/{ref}/job', HaulageJob::class)->name('orders.job');
    Route::get('/orders/{ref}/gate', FarmGate::class)->name('orders.gate');
    Route::get('/orders/{ref}/code', HaulageCode::class)->name('orders.code');
    Route::get('/orders/{ref}/return', DepotReturn::class)->name('orders.return');
    Route::get('/orders/{ref}/collect', MillCollection::class)->name('orders.collect');
    Route::get('/orders/{ref}/resolve', ArbiterPanel::class)->name('orders.resolve');
    Route::get('/orders/{ref}', OrderTracking::class)->name('orders.track');
    Route::get('/proofs/{proof}/photo', ProofPhotoController::class)->middleware('signed')->whereNumber('proof')->name('proofs.photo');
});
