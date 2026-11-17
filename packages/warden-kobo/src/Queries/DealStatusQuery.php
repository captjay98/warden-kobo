<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\DealState;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Ui\NextStepResolver;

/**
 * The status a tool or screen reports for a draft or deal by ref (design 19.7): state, next step for the caller's role,
 * and whether a payment was blocked and why. Read-only; null when the ref is not in this workspace.
 */
final class DealStatusQuery
{
    /** @return array{ref: string, state: string, next_step: ?array{text_key: string, role: string, deadline_at: ?string}, payment_blocked: bool, blocked_reason?: string}|null */
    public static function forRef(int $workspaceId, string $ref, string $role, ?WkUser $member = null): ?array
    {
        $query = DB::table('warden_drafts')->where('workspace_id', $workspaceId)->where('ref', $ref);
        if ($member !== null) {
            VisibleDeals::asProposer($query, $member, 'warden_drafts.id');
        }
        $draft = $query->first();
        if ($draft === null) {
            return null;
        }
        $deal = DB::table('escrow_deals')->where('workspace_id', $workspaceId)->where('draft_id', $draft->id)->first();
        if ($deal === null) {
            $state = $draft->cancelled_at !== null ? 'cancelled' : 'drafted';

            return ['ref' => $ref, 'state' => $state, 'next_step' => null, 'payment_blocked' => false];
        }

        $state = DealState::from((string) $deal->state);
        $step = NextStepResolver::forState($state, $role, $deal->deadline_at === null ? null : CarbonImmutable::parse($deal->deadline_at)->utc());
        $blocked = DB::table('escrow_events')->where('deal_id', $deal->id)->where('event', 'payment_blocked')->orderByDesc('id')->first();
        $out = ['ref' => $ref, 'state' => $state->value, 'next_step' => $step?->toArray(), 'payment_blocked' => $blocked !== null];
        if ($blocked !== null) {
            $meta = json_decode((string) $blocked->meta, true);
            $out['blocked_reason'] = (string) ($meta['check'] ?? 'unknown');
        }

        return $out;
    }
}
