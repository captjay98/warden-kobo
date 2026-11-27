<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Banks\BankDirectory;
use Illuminate\Http\JsonResponse;

/** The bank picker's list (realism R-01): codes, names, types and the eight popular banks, cached for a day in the live driver. */
final class BankController extends ApiController
{
    public function index(BankDirectory $banks): JsonResponse
    {
        return $this->envelope($banks->all());
    }
}
