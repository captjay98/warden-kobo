<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Escrow\DealState;
use WardenKobo\Ops\OpsContext;

/** What needs a person: disputed deals, deals whose deadline falls within 24 hours, and webhooks that matched nothing. */
final class AttentionQueue
{
    /** @return array{items: list<array{kind: string, ref: string, note: string, url: ?string}>, notes: list<string>} */
    public static function build(OpsContext $c): array
    {
        $items = [];
        $notes = [];

        if (Schema::hasTable('escrow_deals') && Schema::hasTable('warden_drafts')) {
            $terminal = array_map(fn (DealState $s): string => $s->value, array_filter(DealState::cases(), fn (DealState $s): bool => $s->isTerminal()));
            $horizon = $c->clock->now()->addHours(24)->toIso8601String();
            $rows = DB::table('escrow_deals as d')->join('warden_drafts as dr', 'dr.id', '=', 'd.draft_id')
                ->where('d.workspace_id', $c->workspaceId)
                ->where(fn ($q) => $q->where('d.state', DealState::DisputedPendingResolution->value)
                    ->orWhere(fn ($q2) => $q2->whereNotIn('d.state', $terminal)->whereNotNull('d.deadline_at')->where('d.deadline_at', '<=', $horizon)))
                ->orderBy('d.id', 'desc')->limit(50)->get(['d.id', 'd.state', 'd.deadline_at', 'dr.ref']);
            foreach ($rows as $r) {
                $ref = (string) ($r->ref ?? '');
                $disputed = $r->state === DealState::DisputedPendingResolution->value;
                $items[] = [
                    'kind' => $disputed ? 'Disputed' : 'Deadline soon', 'ref' => $ref,
                    'note' => $disputed ? 'Waiting for a person to resolve it.' : 'Deadline at '.$r->deadline_at.' ('.$r->state.').',
                    'url' => $ref === '' ? null : route('warden-kobo.ops.escrow', $ref),
                ];
            }
        }

        if (Schema::hasTable('webhook_events')) {
            $hooks = DB::table('webhook_events')->where('workspace_id', $c->workspaceId)->where('unmatched', true)->orderBy('id', 'desc')->limit(20)->get(['event_id', 'type', 'received_at']);
            foreach ($hooks as $h) {
                $items[] = ['kind' => 'Unmatched webhook', 'ref' => (string) $h->event_id, 'note' => $h->type.' received at '.$h->received_at.' matched no deal.', 'url' => null];
            }
        } else {
            $notes[] = Kpis::missing('webhook_events');
        }

        return ['items' => $items, 'notes' => $notes];
    }
}
