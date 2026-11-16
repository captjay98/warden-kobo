<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use WardenKobo\Http\Middleware\RequireSignedIn;
use WardenKobo\Http\Middleware\SweepOnRead;

// Member accounts, mounted once by the package for both apps (R21, R12.2). Apps supply copy, layout and theme only.
Route::middleware('web')->group(function () {
    Route::view('sign-up', 'wk::accounts.page', ['component' => 'wk-sign-up'])->name('warden-kobo.member.signup');
    Route::view('sign-in', 'wk::accounts.page', ['component' => 'wk-sign-in'])->name('warden-kobo.member.signin');

    Route::middleware([RequireSignedIn::class, SweepOnRead::class])->group(function () {
        Route::view('verify-phone', 'wk::accounts.page', ['component' => 'wk-verify-phone'])->name('warden-kobo.member.verify');
        Route::view('profile', 'wk::accounts.page', ['component' => 'wk-profile'])->name('warden-kobo.member.profile');
        Route::post('sign-out', function (Request $request): RedirectResponse {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('warden-kobo.member.signin');
        })->name('warden-kobo.member.signout');
    });
});
