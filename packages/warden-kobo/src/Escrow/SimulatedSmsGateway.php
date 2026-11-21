<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;

/**
 * The simulated SMS channel (design 6.6). Messages are rows, never sent. A message counts as delivered at the earlier of
 * the buyer opening the drawer and queued_at + 60s, so a Time Machine jump yields a deterministic timestamp. Delivery of the
 * arrival message starts the 48h pickup clock. No message ever carries a code (R7.4).
 */
final class SimulatedSmsGateway
{
    public const DELIVERY_SECONDS = 60;

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock)
    {
    }

    public function queue(int $dealId, string $toRole, string $body): int
    {
        $now = $this->clock->now()->toIso8601String();
        $id = (int) DB::table('sms_messages')->insertGetId([
            'workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'to_role' => $toRole, 'body' => $body, 'queued_at' => $now,
        ]);
        DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->whereNull('sms_queued_at')->update(['sms_queued_at' => $now]);

        return $id;
    }

    /** The buyer opened the SMS drawer: deliver this deal's pending messages. */
    public function open(int $dealId): void
    {
        DB::transaction(function () use ($dealId): void {
            $rows = DB::table('sms_messages')->where('workspace_id', $this->workspaceId)->where('deal_id', $dealId)->whereNull('delivered_at')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->deliver($row);
            }
        });
    }

    /** A member opened their inbox: deliver the messages addressed to them (R24.4). */
    public function deliverForUser(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $rows = DB::table('sms_messages')->where('workspace_id', $this->workspaceId)->where('to_user_id', $userId)->whereNull('delivered_at')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->deliver($row);
            }
        });
    }

    /** The sweeper: deliver every message queued at least 60s ago, at queued_at + 60s. Returns how many. */
    public function deliverDue(): int
    {
        return DB::transaction(function (): int {
            $cutoff = $this->clock->now()->subSeconds(self::DELIVERY_SECONDS)->toIso8601String();
            $rows = DB::table('sms_messages')->where('workspace_id', $this->workspaceId)->whereNull('delivered_at')->where('queued_at', '<=', $cutoff)->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->deliver($row);
            }

            return $rows->count();
        });
    }

    private function deliver(object $row): void
    {
        $queued = CarbonImmutable::parse($row->queued_at);
        $at = $queued->addSeconds(self::DELIVERY_SECONDS);
        $now = $this->clock->now();
        if ($now->lessThan($at)) {
            $at = $now;
        }
        DB::table('sms_messages')->where('id', $row->id)->update(['delivered_at' => $at->toIso8601String()]);

        // Only the arrival message starts the pickup clock; a deadline or dispute notice to a member must not.
        if ($row->deal_id === null || ! in_array((string) ($row->kind ?? 'notice'), ['notice', 'arrival'], true)) {
            return;
        }
        $deal = DB::table('escrow_deals')->where('id', $row->deal_id)->lockForUpdate()->first();
        if ($deal === null || $deal->sms_delivered_at !== null) {
            return;
        }
        $update = ['sms_delivered_at' => $at->toIso8601String()];
        if ($deal->state === DealState::Arrived->value && $deal->deadline_at === null) {
            $update['deadline_kind'] = 'pickup';
            $update['deadline_at'] = $at->addHours(DealWindows::hoursFor(DealWindows::forDeal($deal), 'pickup'))->toIso8601String();
        }
        DB::table('escrow_deals')->where('id', $deal->id)->update($update);
    }
}
