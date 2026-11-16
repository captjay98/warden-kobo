<?php

declare(strict_types=1);

namespace WardenKobo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

/**
 * Sweep-on-read (R27.1, R27.4, R27.6): before a read route renders, apply the due deadline of the deals it may show
 * (at most 50) and deliver the member's due SMS. A member sweeps what that member can see; a judge or the owner sweeps the
 * whole workspace. Idempotent under concurrency, because every transition carries the sweep key (R27.7).
 */
final class SweepOnRead
{
    public const LIMIT = 50;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof WkUser && $user->workspace_id !== null) {
            $this->sweep($user);
        }

        return $next($request);
    }

    private function sweep(WkUser $user): void
    {
        $workspace = Workspace::find((int) $user->workspace_id);
        if ($workspace === null) {
            return;
        }
        $base = app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : new SystemClock();
        $clock = $workspace->clock($base);
        $resolver = app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
        $sweeper = new DeadlineSweeper($base, $resolver);

        if ($user->kind === 'member') {
            $sweeper->sweepDeals($workspace, VisibleDeals::dueIds($user, $clock, self::LIMIT), self::LIMIT);
            (new SimulatedSmsGateway($workspace->id, $clock))->deliverForUser((int) $user->id);

            return;
        }
        $sweeper->sweepDealsAt($workspace->id, $clock, null, self::LIMIT);
        (new SimulatedSmsGateway($workspace->id, $clock))->deliverDue();
    }
}
