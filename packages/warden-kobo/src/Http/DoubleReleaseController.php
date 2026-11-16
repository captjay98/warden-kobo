<?php

declare(strict_types=1);

namespace WardenKobo\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use WardenKobo\Demo\BreakIt;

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
        $started = microtime(true);
        $result = $breakIt->releaseAttempt((int) $rig['deal'], (int) $rig['naive_buyer'], (int) $rig['naive_seller'], (int) $rig['total_minor'], $attempt);

        return new JsonResponse(['attempt' => $attempt, 'warden' => $result['warden'], 'started_at' => $started, 'finished_at' => microtime(true)]);
    }
}
