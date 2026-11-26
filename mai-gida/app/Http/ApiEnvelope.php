<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;

/** The one error-envelope builder (design §8) — a static class, so bootstrap can be re-required. */
final class ApiEnvelope
{
    public static function error(string $code, int $status, array $fields = [], ?string $message = null): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => array_filter([
                'code' => $code,
                'message' => $message ?? 'The request was refused.',
                'fields' => $fields !== [] ? $fields : null,
            ], static fn ($v) => $v !== null),
        ], $status);
    }
}
