<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Actions;

use WardenKobo\Clock\SystemClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;

/**
 * "Run Deadline Sweep Now" for the session workspace only. DeadlineSweeper::sweep() loops every workspace, so this uses
 * sweepDealsAt. Expiring drafts is private to sweep(), so this sweeps deals and delivers due SMS only.
 */
final class RunSweep
{
    public const LIMIT = 500;

    /** @return array{deals: int, sms: int} */
    public static function run(OpsContext $c): array
    {
        $base = app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : new SystemClock();
        $resolver = app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
        $deals = (new DeadlineSweeper($base, $resolver))->sweepDealsAt($c->workspaceId, $c->clock, null, self::LIMIT);
        $sms = (new SimulatedSmsGateway($c->workspaceId, $c->clock))->deliverDue();

        return ['deals' => $deals, 'sms' => $sms];
    }
}
