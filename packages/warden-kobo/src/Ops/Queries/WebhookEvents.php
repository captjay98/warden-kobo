<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Ops\OpsRedact;

/** Webhook events of the workspace. There is no failed status, so "failed" is unmatched. The stored result is redacted on read. */
final class WebhookEvents
{
    public const LIMIT = 100;

    /** @return list<array{id: int, event_id: string, type: string, unmatched: bool, received_at: string}> */
    public static function list(int $workspaceId, bool $unmatchedOnly): array
    {
        $q = DB::table('webhook_events')->where('workspace_id', $workspaceId);
        if ($unmatchedOnly) {
            $q->where('unmatched', true);
        }

        return $q->orderBy('id', 'desc')->limit(self::LIMIT)->get(['id', 'event_id', 'type', 'unmatched', 'received_at'])
            ->map(fn (object $r): array => ['id' => (int) $r->id, 'event_id' => (string) $r->event_id, 'type' => (string) $r->type, 'unmatched' => (bool) $r->unmatched, 'received_at' => (string) $r->received_at])
            ->values()->all();
    }

    /** @return ?array{event_id: string, payload: string} null when the event is not in this workspace */
    public static function payload(int $workspaceId, int $id): ?array
    {
        $r = DB::table('webhook_events')->where('workspace_id', $workspaceId)->where('id', $id)->first(['event_id', 'result']);

        return $r === null ? null : ['event_id' => (string) $r->event_id, 'payload' => OpsRedact::json($r->result)];
    }
}
