<?php

declare(strict_types=1);

namespace WardenKobo\Processor;

use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;

/**
 * Reconcile-only handling of a verified sandbox event (design 8, R10.2-R10.3).
 *
 * It never places a hold and never writes a ledger row: funding happens once, in Warden::approve(), under
 * fund:{charge_id}. The only write is one webhook_events row; a repeat event id hits the unique key and
 * gets the stored result back.
 */
final class WebhookReconciler
{
    public function __construct(private readonly Clock $base = new SystemClock())
    {
    }

    /**
     * @param  array<mixed>  $event
     * @return array{status: string, duplicate: bool, stored: bool, deal_id: int|null}
     */
    public function handle(array $event): array
    {
        $eventId = $event['id'] ?? null;
        $type = $event['type'] ?? null;
        $data = is_array($event['data'] ?? null) ? $event['data'] : [];
        $chargeId = $data['charge_id'] ?? null;
        $reference = $data['reference'] ?? null;

        if (! is_string($eventId) || $eventId === '' || ! is_string($type) || $type === '') {
            throw new ProcessorException('event needs a string id and type');
        }

        $parsed = is_string($reference) ? self::parseReference($reference) : null;
        $workspace = $parsed === null ? null : DB::table('workspaces')->where('id', $parsed[0])->first();
        if ($workspace === null) {
            // No workspace to own the row (webhook_events.workspace_id is required): acknowledge, store nothing.
            return ['status' => 'unmatched', 'duplicate' => false, 'stored' => false, 'deal_id' => null];
        }
        $workspaceId = (int) $workspace->id;

        return DB::transaction(function () use ($workspaceId, $workspace, $eventId, $type, $chargeId, $parsed): array {
            $stored = DB::table('webhook_events')->where('workspace_id', $workspaceId)->where('event_id', $eventId)->first();
            if ($stored !== null) {
                return self::replay($stored);
            }

            $dealId = $type === 'charge.success' && is_string($chargeId)
                ? $this->matchedDeal($workspaceId, $parsed[1], $chargeId)
                : null;
            $result = ['status' => $dealId === null ? 'unmatched' : 'reconciled', 'deal_id' => $dealId];
            $now = (new WorkspaceClock($this->base, (int) $workspace->clock_offset_seconds))->now();

            $inserted = DB::table('webhook_events')->insertOrIgnore([
                'workspace_id' => $workspaceId,
                'event_id' => $eventId,
                'type' => $type,
                'result' => json_encode($result, JSON_THROW_ON_ERROR),
                'unmatched' => $dealId === null,
                'received_at' => $now->toIso8601String(),
            ]);

            if ($inserted === 0) {
                // A concurrent delivery won the unique key: return what it stored.
                $row = DB::table('webhook_events')->where('workspace_id', $workspaceId)->where('event_id', $eventId)->first();

                return self::replay($row);
            }

            return [...$result, 'duplicate' => false, 'stored' => true];
        });
    }

    /** The deal is matched only when the draft is approved and its funding posting fund:{charge_id} and hold exist. */
    private function matchedDeal(int $workspaceId, int $draftId, string $chargeId): ?int
    {
        if (! DB::table('warden_approvals')->where('workspace_id', $workspaceId)->where('draft_id', $draftId)->exists()) {
            return null;
        }
        $deal = DB::table('escrow_deals')->where('workspace_id', $workspaceId)->where('draft_id', $draftId)->first();
        if ($deal === null) {
            return null;
        }
        $funded = DB::table('kobo_postings')->where('workspace_id', $workspaceId)->where('idempotency_key', "fund:{$chargeId}")->exists();
        $held = DB::table('kobo_holds')->where('workspace_id', $workspaceId)->where('deal_id', $deal->id)->exists();

        return $funded && $held ? (int) $deal->id : null;
    }

    /** @return array{0: int, 1: int}|null workspace id and draft id from the sandbox reference "ws{N}:draft{M}" */
    private static function parseReference(string $reference): ?array
    {
        if (preg_match('/\Aws([1-9]\d{0,17}):draft([1-9]\d{0,17})\z/', $reference, $m) !== 1) {
            return null;
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /** @return array{status: string, duplicate: bool, stored: bool, deal_id: int|null} */
    private static function replay(object $row): array
    {
        $result = json_decode((string) $row->result, true, 512, JSON_THROW_ON_ERROR);

        return ['status' => (string) $result['status'], 'duplicate' => true, 'stored' => true, 'deal_id' => $result['deal_id'] ?? null];
    }
}
