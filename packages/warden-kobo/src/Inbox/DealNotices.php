<?php

declare(strict_types=1);

namespace WardenKobo\Inbox;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;

/**
 * The notices a transition writes to the members of a deal (R24.2, design 20.6), in the same transaction as the transition:
 * arrival (the buyer), each deadline, a blocked payment (parties and resolvers), a dispute opened (parties and resolvers) and a
 * dispute resolved. A deal with no member parties (a judge sandbox) gets none. A notice never names a code (R24.5).
 */
final class DealNotices
{
    private const DEADLINE_EVENTS = ['dispatch_expired', 'transit_expired', 'pickup_expired', 'return_expired', 'collection_expired'];

    /** @return bool true when an arrival notice was written to a member, so the sandbox SMS row is not needed */
    public static function write(Deal $deal, EscrowEvent $event, Clock $clock): bool
    {
        $parties = DB::table('deal_parties')->where('draft_id', $deal->draftId)->get(['role', 'user_id']);
        if ($parties->isEmpty()) {
            return false;
        }
        $resolvers = fn (): array => DB::table('wk_grants')->where('workspace_id', $deal->workspaceId)->where('role', 'resolver')->whereNull('scope_ref')->pluck('user_id')->map(fn ($i): int => (int) $i)->all();
        $all = $parties->pluck('user_id')->map(fn ($i): int => (int) $i)->all();

        [$kind, $key, $ids, $about] = match (true) {
            $event === EscrowEvent::Arrive => ['arrival', 'arrived', $parties->where('role', 'buyer')->pluck('user_id')->map(fn ($i): int => (int) $i)->all(), 'buyer'],
            in_array($event->value, self::DEADLINE_EVENTS, true) => ['deadline', 'deadline_'.$event->value, $all, null],
            $event === EscrowEvent::PaymentBlocked => ['blocked', 'payment_blocked', [...$all, ...$resolvers()], null],
            $event === EscrowEvent::Dispute, $event === EscrowEvent::SellerContest => ['dispute', 'dispute_opened', [...$all, ...$resolvers()], null],
            $event === EscrowEvent::Resolve => ['dispute', 'dispute_resolved', $all, null],
            default => [null, null, [], null],
        };
        if ($kind === null || $ids === []) {
            return false;
        }
        $ref = (string) DB::table('warden_drafts')->where('id', $deal->draftId)->value('ref');
        $notifier = new Notifier();
        foreach (WkUser::query()->whereIn('id', array_values(array_unique($ids)))->orderBy('id')->get() as $user) {
            $notifier->to($user, $kind, $key, ['ref' => $ref], $deal->id, $about, $clock);
        }

        return $event === EscrowEvent::Arrive;
    }
}
