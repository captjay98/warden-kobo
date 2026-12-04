<?php

declare(strict_types=1);

namespace App\Deals;

use Illuminate\Support\Facades\DB;
use Throwable;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\JudgeLimits;
use WardenKobo\Workspace\SampleDealSeeder;

/**
 * A new judge workspace gets one funded sample hold (the Break It letting: Barnawa GRA, ₦1,320,000), built through the
 * real letting path, so the judge console opens on a live deal (R16.1).
 */
final class JudgeSampleSeeder implements SampleDealSeeder
{
    public function __construct(private readonly BreakItDemo $demo) {}

    public function seed(int $workspaceId): void
    {
        if (! JudgeLimits::canCreateDeal($workspaceId)) {
            return;
        }

        // Sign-up runs before anyone is signed in, so the engine needs the new workspace named for the length of the seed.
        $previous = CurrentWorkspace::id();
        CurrentWorkspace::set($workspaceId);
        try {
            // A savepoint: a failed seed is rolled back and reported, and the judge's sign-up still succeeds without it.
            DB::transaction(fn () => $this->demo->fundedDemoDeal());
        } catch (Throwable $e) {
            report($e);
        } finally {
            $previous === null ? CurrentWorkspace::clear() : CurrentWorkspace::set($previous);
        }
    }
}
