<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\Api\HandoverController;
use App\Http\Controllers\Api\InboxController;
use App\Http\Controllers\Api\LettingController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\ListingPhotoController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\MediaFileController;
use App\Http\Controllers\Api\DisputeThreadController;
use App\Http\Controllers\Api\PaystackWebhookController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StateController;
use App\Http\Controllers\Api\TodayController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\WhatsAppVerifyController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Middleware\VerifyWhatsAppSignature;
use Illuminate\Support\Facades\Route;

// MaiGida v1 JSON API (MG-R10): domain endpoints added in Wave M1-M2.
Route::prefix('v1')->group(function (): void {
    Route::get('/ping', fn () => response()->json([
        'ok' => true,
        'data' => ['app' => 'mai-gida', 'version' => 'v1'],
        'meta' => ['workspace' => 'sandbox'],
    ]));

    // Explore: the two-tier listing feed (MG-R3). Public browse; publishing and importing need an account.
    Route::get('/listings', [ListingController::class, 'index']);
    Route::get('/listings/{id}', [ListingController::class, 'show']);

    // A listing photo or a dispute attachment, through a signed link that lasts minutes (the signature is the authority).
    Route::get('/media/{upload}', [MediaFileController::class, 'show'])->whereNumber('upload')->middleware('signed')->name('media.file');

    // Pickers: the bank list (R-01) and the states with their rule (R-11). Public reference data.
    Route::get('/banks', [BankController::class, 'index']);
    Route::get('/states', [StateController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function (): void {
        // The member's own view (MG-R10.1).
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Publishing + importing (MG-R3.2, MG-R3.5).
        Route::post('/listings', [ListingController::class, 'store']);
        Route::post('/listings/check', [ListingController::class, 'check'])->middleware('throttle:60,1');
        Route::post('/listings/import', [ListingController::class, 'import']);
        Route::post('/listings/{id}/photos', [ListingPhotoController::class, 'store'])->whereNumber('id');
        Route::put('/listings/{id}/photos/order', [ListingPhotoController::class, 'reorder'])->whereNumber('id');
        Route::delete('/listings/{id}/photos/{photo}', [ListingPhotoController::class, 'destroy'])->whereNumber(['id', 'photo']);

        // Verification: NUBAN+NIN bank identity and the 3-path property proof (MG-R4).
        Route::post('/verifications/bank/resolve', [VerificationController::class, 'resolveBank']);
        Route::post('/verifications/bank', [VerificationController::class, 'bank']);
        Route::post('/verifications/property/meter', [VerificationController::class, 'meter']);
        Route::post('/verifications/property/meter/lookup', [VerificationController::class, 'meterLookup']);
        Route::post('/verifications/property/bill', [VerificationController::class, 'bill']);
        Route::post('/verifications/property/live-video', [VerificationController::class, 'liveVideo']);

        // Landlord to agent links (R23.9): invite by phone, the agent accepts, the landlord lists their agents.
        Route::post('/agents/invite', [AgentController::class, 'invite']);
        Route::get('/agents/invites', [AgentController::class, 'pending']);
        Route::post('/agents/invites/{invite}/accept', [AgentController::class, 'accept'])->whereNumber('invite');
        Route::get('/agents', [AgentController::class, 'index']);

        // Quotes: the interactive fee check (MG-R2, MG-R9.1).
        Route::post('/quotes/check', [QuoteController::class, 'check']);

        // Lettings (all mutations through PartyGate/DraftGateway — MG-R5, design §8).
        Route::get('/today', TodayController::class);
        Route::get('/lettings', [LettingController::class, 'index']);
        Route::post('/lettings', [LettingController::class, 'store']);
        Route::get('/lettings/{ref}', [LettingController::class, 'show']);
        Route::post('/lettings/{ref}/landlord-lock', [LettingController::class, 'landlordLock']);
        Route::post('/lettings/{ref}/checkout', [LettingController::class, 'checkout']);
        Route::post('/lettings/{ref}/flat-ready', [HandoverController::class, 'flatReady']);
        Route::post('/lettings/{ref}/keys-ready', [HandoverController::class, 'keysReady']);
        Route::post('/lettings/{ref}/extend', [HandoverController::class, 'extend']);
        Route::post('/lettings/{ref}/keys-received', [HandoverController::class, 'keysReceived']);
        Route::post('/lettings/{ref}/codes/reveal', [HandoverController::class, 'revealCodes']);
        Route::post('/lettings/{ref}/codes/submit', [HandoverController::class, 'submitCodes']);
        Route::post('/lettings/{ref}/disputes', [DisputeController::class, 'store']);
        Route::post('/lettings/{ref}/resolve', [DisputeController::class, 'resolve']);

        // The dispute thread: words and files between the parties and the granted resolver. It never decides anything.
        Route::get('/lettings/{ref}/dispute/messages', [DisputeThreadController::class, 'index']);
        Route::post('/lettings/{ref}/dispute/messages', [DisputeThreadController::class, 'store'])->middleware('throttle:dispute-thread');

        // The stamped tenancy receipt (MG-R7.5): only the people on the letting may download it.
        Route::get('/lettings/{ref}/receipt.pdf', ReceiptController::class);

        // Inbox + settings (MG-R10.1): the package Inbox and the member's own profile.
        Route::get('/inbox', [InboxController::class, 'index']);
        Route::get('/inbox/unread', [InboxController::class, 'unread']);
        Route::patch('/settings', [SettingsController::class, 'update']);

        // Media (fix 4): evidence photo, utility bill, live video. Throttled; the file is owned by whoever sent it.
        Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:30,1');
    });

    // Sign-up, sign-in and the phone OTP — the only unauthenticated member endpoints.
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);

    // NIP checkout: the Paystack `charge.success` webhook (MG-R6). Signature is the auth.
    Route::post('/webhooks/paystack', PaystackWebhookController::class);
    Route::post('/webhooks/nip', PaystackWebhookController::class);

    // WhatsApp quote bot (MG-R8.3): accepts the Cloud API payload or the sandbox simulator.
    Route::get('/webhooks/whatsapp', WhatsAppVerifyController::class)->middleware('throttle:whatsapp');
    Route::post('/webhooks/whatsapp', WhatsAppWebhookController::class)
        ->middleware([VerifyWhatsAppSignature::class, 'throttle:whatsapp']);
});
