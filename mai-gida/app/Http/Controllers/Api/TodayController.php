<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\TodayRequest;
use App\Services\Lettings\LettingBoard;
use Illuminate\Http\JsonResponse;

/** The "needs me" board (web workspace): what is the signed-in member's to do now, closest deadline first. Reads only. */
final class TodayController extends ApiController
{
    public function __construct(private readonly LettingBoard $board) {}

    public function __invoke(TodayRequest $request): JsonResponse
    {
        return $this->envelope($this->board->today($request->user()));
    }
}
