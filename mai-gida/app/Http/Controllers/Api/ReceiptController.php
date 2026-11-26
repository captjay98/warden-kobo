<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Handover\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /api/v1/lettings/{ref}/receipt.pdf` (MG-R7.5, design §8). Thin: the Request and the `ref` go
 * straight to the service, which resolves the letting, authorizes the caller through `LettingPolicy`
 * and returns the stamped PDF — the controller holds no query and no rule of its own.
 */
final class ReceiptController extends Controller
{
    public function __construct(private readonly ReceiptService $receipts) {}

    public function __invoke(Request $request, string $ref): Response
    {
        return $this->receipts->downloadFor($request->user(), $ref);
    }
}
