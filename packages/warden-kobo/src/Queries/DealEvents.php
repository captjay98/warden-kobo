<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Illuminate\Support\Facades\DB;

/** A deal's event history (timeline, tamper evidence for the resolver). Read-only, workspace-scoped. */
final class DealEvents
{
    /** @return list<array{at: string, event: string, from: ?string, to: string, actor: string, meta: array<string, mixed>}> */
    public static function forDeal(int $workspaceId, int $dealId): array
    {
        return DB::table('escrow_events')->where('workspace_id', $workspaceId)->where('deal_id', $dealId)->orderBy('id')->get()
            ->map(fn (object $r): array => [
                'at' => (string) $r->created_at, 'event' => (string) $r->event, 'from' => $r->from_state, 'to' => (string) $r->to_state,
                'actor' => (string) $r->actor_role, 'meta' => json_decode((string) ($r->meta ?? 'null'), true) ?? [],
            ])->all();
    }

    /** The most recent payment_blocked event's evidence, or null. */
    public static function blocked(int $workspaceId, int $dealId): ?array
    {
        $events = array_values(array_filter(self::forDeal($workspaceId, $dealId), fn (array $e): bool => $e['event'] === 'payment_blocked'));

        return $events === [] ? null : end($events)['meta'];
    }
}
