<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\QuoteCheckRequest;
use App\Services\Quotes\QuoteCheckService;
use Illuminate\Http\JsonResponse;

/** The interactive fee check over /api/v1 (MG-R2, MG-R9.1, design §8): exact integer-kobo savings. */
final class QuoteController extends ApiController
{
    public function __construct(private readonly QuoteCheckService $checks) {}

    public function check(QuoteCheckRequest $request): JsonResponse
    {
        $audit = $this->checks->checkApi(
            $request->user(),
            (string) $request->validated('text'),
            $request->validated('state') === null ? null : (string) $request->validated('state'),
        );

        return $this->envelope($audit);
    }
}
