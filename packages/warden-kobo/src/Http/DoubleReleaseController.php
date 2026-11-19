<?php

declare(strict_types=1);

namespace WardenKobo\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Workspace\CurrentWorkspace;

/**
 * `POST /api/demo/double-release` (R16.6, design 9): one plain JSON request that tries to release the judge's demo deal.
 * The browser fires two together with `Promise.all`; PHP-FPM serves them in parallel. It is CSRF-protected and takes no
 * ids: the rig (demo deal and naive wallets) is the one Break It set up in this judge's session.
 */
final class DoubleReleaseController
{
    public function __invoke(Request $request, BreakIt $breakIt): JsonResponse
    {
        $rig = $request->session()->get('wk.break_it.race');
        $attempt = (string) $request->input('attempt', '');
        if (! is_array($rig) || ! in_array($attempt, ['a', 'b'], true)) {
            return new JsonResponse(['error' => 'Prepare the double release first.'], 422);
        }
        // Two requests make one attempt, so 60 attempts an hour is 120 requests a workspace (HEIST-R7.1).
        $limit = 'wk-heist-race:'.CurrentWorkspace::id();
        if (RateLimiter::tooManyAttempts($limit, 120)) {
            return new JsonResponse(['error' => 'Too many attempts this hour. Try again later.'], 429);
        }
        RateLimiter::hit($limit, 3600);
        $started = microtime(true);
        $result = $breakIt->releaseAttempt((int) $rig['deal'], (int) $rig['naive_buyer'], (int) $rig['naive_seller'], (int) $rig['total_minor'], $attempt);

        return new JsonResponse(['attempt' => $attempt, 'warden' => $result['warden'], 'started_at' => $started, 'finished_at' => microtime(true)]);
    }
}
