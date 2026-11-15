<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use WardenKobo\Processor\SandboxWebhookController;

// No session or CSRF middleware: the HMAC signature is the only credential (design 8, R10.2).
Route::post('/webhooks/sandbox', SandboxWebhookController::class)->name('warden-kobo.webhooks.sandbox');
