<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PaystackWebhookRequest;
use App\Services\Payments\VirtualAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/** Thin controller (R-soc): FormRequest in, Service call, JSON envelope out. Zero queries here. */
final class PaystackWebhookController extends Controller
{
    public function __construct(private readonly VirtualAccountService $accounts) {}

    public function __invoke(PaystackWebhookRequest $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $this->accounts->settleChargeSuccess($request->validated()),
            'meta' => ['workspace' => app()->environment('production') ? 'live' : 'sandbox'],
        ]);
    }
}
