<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\WhatsAppWebhookRequest;
use App\Services\Quotes\QuoteCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/** Thin controller (R-soc): FormRequest in, Service call, JSON envelope out. Zero queries here. */
final class WhatsAppWebhookController extends Controller
{
    public function __construct(private readonly QuoteCheckService $quotes) {}

    public function __invoke(WhatsAppWebhookRequest $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->quotes->checkWhatsApp(
                (string) $request->quoteText(),
                $request->validated()['state'] ?? null,
            ),
            'meta' => ['workspace' => app()->environment('production') ? 'live' : 'sandbox'],
        ]);
    }
}
