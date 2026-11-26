<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

/** Moves this judge workspace's clock by 24, 48 or 72 hours and runs the real sweeper on the vault; the naive wallet has no clock. */
final class TimeTravel implements Move
{
    public function key(): string
    {
        return 'time_travel';
    }

    public function run(Rig $rig, array $input): array
    {
        $hours = filter_var($input['hours'] ?? null, FILTER_VALIDATE_INT);
        if (! is_int($hours) || ! in_array($hours, Workspace::ADVANCE_HOURS, true)) {
            throw new InvalidMoveInput(__('wk::heist.error.hours'));
        }

        $rig->arrive();
        $workspace = Workspace::findOrFail($rig->workspaceId);
        $workspace->advance($hours);
        $base = app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : new SystemClock();
        // The arrival message starts the pickup clock one minute after it was queued, so deliver it first, then sweep this deal.
        (new SimulatedSmsGateway($workspace->id, $workspace->clock($base)))->deliverDue();
        (new DeadlineSweeper($base, app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null))->sweepDeals($workspace, [$rig->dealId], 1);

        $reply = match ($rig->state()) {
            'completed_auto_released', 'completed_released' => __('wk::heist.reply.time_paid'),
            'expired_refunded', 'cancelled_refunded', 'completed_returned_refunded', 'completed_rejected_refunded' => __('wk::heist.reply.time_refunded', ['approver' => app(BreakItAdapter::class)->approverLabel()]),
            'arrived', 'dispatched', 'funded' => __('wk::heist.reply.time_none'),
            default => __('wk::heist.reply.time_moved'),
        };

        return ['reply' => $reply, 'naive_took_minor' => 0, 'naive_minor' => (int) DB::table('naive_wallets')->where('id', $rig->naiveWallet)->value('balance_minor')];
    }
}
