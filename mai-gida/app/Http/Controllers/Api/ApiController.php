<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * Base of every /api/v1 controller: the standard JSON envelope of design §8 —
 * `{"ok": true, "data": {...}, "meta": {"workspace": "sandbox|live"}}` — and nothing else.
 */
abstract class ApiController extends Controller
{
    protected function envelope(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $data,
            'meta' => ['workspace' => app()->environment('production') ? 'live' : 'sandbox'],
        ], $status);
    }
}
