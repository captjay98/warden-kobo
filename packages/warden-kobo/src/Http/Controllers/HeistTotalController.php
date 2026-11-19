<?php

declare(strict_types=1);

namespace WardenKobo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use WardenKobo\Heist\Totals;

/** `GET /wk/heist-total` (HEIST-R5.4): the one aggregate row as two integers. It reads no input, sets no cookie and is never cached. */
final class HeistTotalController
{
    public function __invoke(): JsonResponse
    {
        return (new JsonResponse(Totals::read()))->header('Cache-Control', 'no-store, private');
    }
}
