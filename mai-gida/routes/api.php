<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\PaystackWebhookController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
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
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/listings', [ListingController::class, 'store']);
        Route::post('/listings/import', [ListingController::class, 'import']);

        // The stamped tenancy receipt (MG-R7.5): only the people on the letting may download it.
        Route::get('/lettings/{ref}/receipt.pdf', ReceiptController::class);
    });

    // NIP checkout: the Paystack `charge.success` webhook (MG-R6). Signature is the auth.
    Route::post('/webhooks/paystack', PaystackWebhookController::class);

    // WhatsApp quote bot (MG-R8.3): accepts the Cloud API payload or the sandbox simulator.
    Route::post('/webhooks/whatsapp', WhatsAppWebhookController::class);
});
