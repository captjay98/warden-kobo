<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Http\JudgeAuthController;

// Mounted once by the package for both apps (design 12, R12.2). Apps supply config values and a layout, never their own sign-up.
Route::middleware('web')->prefix('judge')->group(function () {
    Route::redirect('/', '/judge/signup');
    Route::get('signup', [JudgeAuthController::class, 'signupForm'])->name('warden-kobo.judge.signup');
    Route::post('signup', [JudgeAuthController::class, 'signup'])->name('warden-kobo.judge.signup.store');
    Route::get('login', [JudgeAuthController::class, 'loginForm'])->name('warden-kobo.judge.login');
    Route::post('login', [JudgeAuthController::class, 'login'])->name('warden-kobo.judge.login.store');
    Route::post('logout', [JudgeAuthController::class, 'logout'])->name('warden-kobo.judge.logout');
});
