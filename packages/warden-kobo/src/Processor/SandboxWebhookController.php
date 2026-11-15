<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;

/** POST /webhooks/sandbox: verify X-Signature (HMAC-SHA256 of the raw body), then reconcile only (design 8). */
final class SandboxWebhookController
{
    public function __invoke(Request $request, WebhookReconciler $reconciler): JsonResponse
    {
        $secret = (string) config('warden-kobo.webhook_secret', '');
        $body = (string) $request->getContent();
        $signature = (string) $request->header('X-Signature', '');

        if ($secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha256', $body, $secret), $signature)) {
            return new JsonResponse(['error' => 'invalid signature'], 401);
        }

        try {
            $event = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new JsonResponse(['error' => 'body is not JSON'], 400);
        }
        if (! is_array($event)) {
            return new JsonResponse(['error' => 'body is not a JSON object'], 400);
        }

        try {
            $result = $reconciler->handle($event);
        } catch (ProcessorException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        }

        return new JsonResponse([
            'status' => $result['status'],
            'duplicate' => $result['duplicate'],
            'deal_id' => $result['deal_id'],
        ], $result['stored'] ? 200 : 202);
    }
}
