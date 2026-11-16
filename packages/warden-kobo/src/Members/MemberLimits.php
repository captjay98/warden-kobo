<?php

declare(strict_types=1);

namespace WardenKobo\Members;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\DealState;

/**
 * Limits per member in the live workspace (R26.6, design 20.9): live deals they proposed (5), open drafts they proposed (10)
 * and AI calls an hour (20). The judge limits of R16.11 do not apply to members.
 */
final class MemberLimits
{
    /** @throws MemberLimitException */
    public function assertCanCreateDeal(WkUser $member): void
    {
        $terminal = array_map(fn (DealState $s): string => $s->value, array_filter(DealState::cases(), fn (DealState $s): bool => $s->isTerminal()));
        $live = DB::table('escrow_deals as e')->join('deal_parties as p', fn ($j) => $j->on('p.draft_id', '=', 'e.draft_id')->where('p.role', '=', 'proposer'))
            ->where('p.user_id', $member->id)->whereNotIn('e.state', $terminal)->count();
        if ($live >= (int) config('warden-kobo.members.max_live_deals', 5)) {
            throw new MemberLimitException('live_deals');
        }
    }

    /** @throws MemberLimitException */
    public function assertCanDraft(WkUser $member): void
    {
        $now = Clocks::forWorkspace((int) $member->workspace_id)->now()->toIso8601String();
        $open = DB::table('warden_drafts as d')->join('deal_parties as p', fn ($j) => $j->on('p.draft_id', '=', 'd.id')->where('p.role', '=', 'proposer'))
            ->where('p.user_id', $member->id)->whereNull('d.cancelled_at')->where('d.expires_at', '>', $now)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('warden_approvals as a')->whereColumn('a.draft_id', 'd.id'))->count();
        if ($open >= (int) config('warden-kobo.members.max_open_drafts', 10)) {
            throw new MemberLimitException('open_drafts');
        }
    }

    /** Counts one AI call against the member's hour. @throws MemberLimitException */
    public function assertAiCall(WkUser $member): void
    {
        $key = 'member:ai:'.$member->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('warden-kobo.members.max_ai_calls_per_hour', 20))) {
            throw new MemberLimitException('ai_calls');
        }
        RateLimiter::hit($key, 3600);
    }
}
