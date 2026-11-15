<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Workspace;

/**
 * `warden:sweep` (design 7): for every workspace, on that workspace's own clock, deliver due SMS, apply the system event of
 * each due deadline, and cancel expired unapproved drafts. Each transition carries the key `sweep:{deal}:{state}:{deadline}`,
 * and Escrow::apply replays by key under the deal-row lock, so repeated or concurrent sweeps act once (R9.3). A blocked
 * payout leaves the deal disputed with no deadline, so it is never selected again.
 */
final class DeadlineSweeper
{
    private const EVENT_BY_KIND = [
        'dispatch' => EscrowEvent::DispatchExpired,
        'transit' => EscrowEvent::TransitExpired,
        'pickup' => EscrowEvent::PickupExpired,
        'return' => EscrowEvent::ReturnExpired,
        'collection' => EscrowEvent::CollectionExpired,
    ];

    public function __construct(private readonly Clock $base, private readonly ?PayoutAccountResolver $resolver = null)
    {
    }

    /** @return array{deals: int, drafts: int, sms: int} how many were acted on in this run */
    public function sweep(): array
    {
        $done = ['deals' => 0, 'drafts' => 0, 'sms' => 0];
        foreach (Workspace::query()->orderBy('id')->pluck('id') as $workspaceId) {
            $workspace = Workspace::find($workspaceId);
            if ($workspace === null) {
                continue;
            }
            $clock = $workspace->clock($this->base);
            $done['sms'] += (new SimulatedSmsGateway($workspace->id, $clock))->deliverDue();
            $done['deals'] += $this->sweepDeals($workspace->id, $clock);
            $done['drafts'] += $this->expireDrafts($workspace->id, $clock);
        }

        return $done;
    }

    private function sweepDeals(int $workspaceId, Clock $clock): int
    {
        $escrow = new Escrow($workspaceId, $clock, $this->resolver);
        $count = 0;
        $due = DB::table('escrow_deals')->where('workspace_id', $workspaceId)->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $clock->now()->toIso8601String())->orderBy('id')->get(['id', 'state', 'deadline_at', 'deadline_kind']);

        foreach ($due as $deal) {
            $event = self::EVENT_BY_KIND[(string) $deal->deadline_kind] ?? null;
            if ($event === null) {
                continue;
            }
            $key = "sweep:{$deal->id}:{$deal->state}:".CarbonImmutable::parse($deal->deadline_at)->toIso8601String();
            try {
                $escrow->apply((int) $deal->id, $event, 'system', $key);
                $count++;
            } catch (IllegalTransitionException) {
                // another worker or a person moved the deal first; nothing to do
            } catch (WardenTamperException) {
                // recorded by Escrow as a blocked payment; the deal is disputed and is not retried
                $count++;
            }
        }

        return $count;
    }

    private function expireDrafts(int $workspaceId, Clock $clock): int
    {
        $now = $clock->now()->toIso8601String();
        $count = 0;
        $drafts = DB::table('warden_drafts as d')->where('d.workspace_id', $workspaceId)->whereNull('d.cancelled_at')->where('d.expires_at', '<=', $now)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('warden_approvals as a')->whereColumn('a.draft_id', 'd.id'))->pluck('d.id');

        foreach ($drafts as $draftId) {
            DB::transaction(function () use ($workspaceId, $draftId, $now, &$count): void {
                $locked = DB::table('warden_drafts')->where('id', $draftId)->whereNull('cancelled_at')->lockForUpdate()->first();
                $approved = DB::table('warden_approvals')->where('draft_id', $draftId)->exists();
                if ($locked === null || $approved) {
                    return;
                }
                DB::table('warden_drafts')->where('id', $draftId)->update(['cancelled_at' => $now]);
                DB::table('escrow_events')->insertOrIgnore([
                    'workspace_id' => $workspaceId, 'deal_id' => null, 'draft_id' => $draftId, 'from_state' => 'drafted', 'to_state' => 'cancelled',
                    'event' => 'draft_expired', 'actor_role' => 'system', 'idempotency_key' => "sweep:draft:{$draftId}",
                    'result' => json_encode(['draft_id' => $draftId, 'event' => 'draft_expired', 'to' => 'cancelled'], JSON_THROW_ON_ERROR), 'created_at' => $now,
                ]);
                $count++;
            });
        }

        return $count;
    }
}
