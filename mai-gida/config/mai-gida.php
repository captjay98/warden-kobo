<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Verification drivers
    |--------------------------------------------------------------------------
    |
    | Sandbox drivers are the default everywhere (local, CI, judge workspaces). Set
    | MAIGIDA_VERIFICATION_LIVE=true only on a live deployment with real credentials below.
    |
    */
    'verification' => [
        'live' => (bool) env('MAIGIDA_VERIFICATION_LIVE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Invisible AI drivers (MG-R9.3)
    |--------------------------------------------------------------------------
    |
    | The deterministic RegexQuoteParser is the default everywhere (local, CI, sandbox).
    | Setting MAIGIDA_QUOTE_AI_ENDPOINT opts a live deployment into the optional LLM quote
    | parser; its output is allowlist-validated and any failure falls back to the regex.
    |
    */
    'ai' => [
        'quote_endpoint' => env('MAIGIDA_QUOTE_AI_ENDPOINT'),
        'quote_api_key' => env('MAIGIDA_QUOTE_AI_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | NIP checkout drivers (dedicated virtual accounts)
    |--------------------------------------------------------------------------
    |
    | The deterministic Sandbox DVA driver is the default everywhere (sandbox moves zero real
    | money, MG-R6.3). Set MAIGIDA_PAYMENTS_LIVE=true only on a live deployment. The webhook
    | secret is the HMAC-SHA512 key that `charge.success` deliveries must carry (MG-R6.1).
    |
    */
    // Where the stamped receipt PDF and the dispute-evidence manifest live. Lambda's disk is read-only and per
    // invocation, so the deploy sets both to s3 (serverless.yml); laptops and tests keep the private local disk.
    'receipts' => ['disk' => env('MAIGIDA_RECEIPTS_DISK', 'local')],
    'disputes' => ['disk' => env('MAIGIDA_DISPUTES_DISK', 'local')],

    'media' => [
        // The disk uploads live on: `local` (private) on a laptop and in tests, an s3 disk on a deploy.
        'disk' => env('MAIGIDA_MEDIA_DISK', 'local'),
        // Listing photos: JPEG/PNG/WebP only, re-encoded on the server (strips EXIF and GPS).
        'listing_photo' => [
            'max_bytes' => (int) env('MAIGIDA_PHOTO_MAX_BYTES', 1_572_864),     // 1.5 MB each
            'max_per_listing' => (int) env('MAIGIDA_PHOTO_MAX_PER_LISTING', 8),
            'quota_bytes' => (int) env('MAIGIDA_PHOTO_QUOTA_BYTES', 26_214_400), // 25 MB per member, all their photos
            'max_pixels' => (int) env('MAIGIDA_PHOTO_MAX_PIXELS', 24_000_000),
            // auto | imagick | gd | none. `none` stores the bytes as sent and refuses any image that carries EXIF.
            'image_driver' => env('MAIGIDA_IMAGE_DRIVER', 'auto'),
        ],
        // Dispute thread attachments, by kind, and the per-letting cap.
        'dispute_attachment' => [
            'max_bytes' => ['photo' => 8_388_608, 'video' => 20_971_520, 'pdf' => 5_242_880],
            'max_per_letting' => (int) env('MAIGIDA_THREAD_MAX_ATTACHMENTS', 10),
            'max_per_message' => 5,
            'posts_per_minute' => (int) env('MAIGIDA_THREAD_POSTS_PER_MINUTE', 20),
        ],
        // How long a signed file URL lives.
        'signed_url_minutes' => (int) env('MAIGIDA_SIGNED_URL_MINUTES', 10),
    ],

    'lettings' => [
        // Fix 10: how far ahead a tenancy may start, in days from today (Lagos). About five years.
        'max_start_days' => (int) env('MAIGIDA_MAX_START_DAYS', 1825),
    ],

    'payments' => [
        'live' => (bool) env('MAIGIDA_PAYMENTS_LIVE', false),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', env('PAYSTACK_SECRET_KEY', '')),
        // R-06: a letting's virtual account lasts this long, and restarts when the tenant asks for it again.
        'account_hours' => 24,
    ],

    // The WhatsApp Cloud API app secret. Set it in production; the webhook refuses unsigned calls there without it.
    'whatsapp' => [
        'app_secret' => env('WHATSAPP_APP_SECRET', ''),
        // The token you type into the Meta app's webhook setup; the GET handshake echoes hub.challenge only when it matches.
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', ''),
    ],

    'vtpass' => [
        'base_url' => env('VTPASS_BASE_URL', 'https://vtpass.com/api'),
        'merchant_key' => env('VTPASS_MERCHANT_KEY'),
        'api_key' => env('VTPASS_API_KEY'),
        'secret_key' => env('VTPASS_SECRET_KEY'),
    ],

    'paystack' => [
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'bank_codes' => [
            'gtbank' => '058',
            'access' => '044',
            'zenith' => '057',
            'kuda' => '50211',
            'uba' => '033',
            'firstbank' => '011',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Option C GPS bounding boxes
    |--------------------------------------------------------------------------
    |
    | [latMin, latMax, lngMin, lngMax] keyed by lowercased LGA/city, with a lowercased state fallback.
    | A locality that is not listed fails closed: a live capture there is refused.
    |
    */
    'geo' => [
        'bounds' => [
            // Kaduna
            'barnawa' => [10.40, 10.65, 7.30, 7.55],
            'kaduna' => [10.35, 10.80, 7.20, 7.65],
            'zaria' => [10.90, 11.25, 7.55, 7.90],
            'kd' => [10.35, 11.30, 7.20, 7.95],
            // Federal Capital Territory
            'wuse' => [9.02, 9.12, 7.42, 7.52],
            'garki' => [8.98, 9.08, 7.40, 7.55],
            'maitama' => [9.05, 9.12, 7.45, 7.55],
            'abuja' => [8.90, 9.20, 7.30, 7.60],
            'fc' => [8.90, 9.20, 7.30, 7.60],
            // Lagos
            'ikeja' => [6.55, 6.65, 3.30, 3.40],
            'lekki' => [6.40, 6.55, 3.40, 3.60],
            'yaba' => [6.48, 6.52, 3.36, 3.40],
            'ikoyi' => [6.43, 6.48, 3.42, 3.48],
            'victoria island' => [6.42, 6.45, 3.40, 3.44],
            'lagos' => [6.35, 6.70, 3.20, 3.70],
            'la' => [6.35, 6.70, 3.20, 3.70],
        ],
    ],

];
