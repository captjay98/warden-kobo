<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Clock\Clock;
use WardenKobo\Inbox\DealNotices;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\ExecuteProfile;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;

/**
 * The escrow engine (design 6.2): one entry point, apply(). Row lock, role check, replay by key, table lookup,
 * payout plan through Warden::execute, state and deadline update, event row. A blocked payment (step 8) is
 * recorded after the rolled-back attempt.
 *
 * shortcut: the workspace is bound at construction, as in Kobo and Warden, until the Workspace model lands in 8.1.
 * shortcut: when a payload omits amounts or parties, the plan input fills them (item = total - carrier fee, fees 0,
 * seller/carrier refs "{role}:{deal}"); the buyer's refund always goes to the payer reference of the charge.
 */
final class Escrow
{
    private const PLANNED = [
        'release', 'pickup_expired', 'cancel', 'dispatch_expired', 'reject_parcel', 'dispute', 'transit_expired',
        'return_expired', 'seller_confirm', 'collection_expired', 'seller_contest', 'payment_blocked',
        'reject_no_return',
    ];

    public const ARRIVAL_SMS = 'Your parcel arrived. Open your link to see your release and reject codes.';

    private readonly Warden $warden;

    /** Set by transition(): an arrival notice went to a member, so the sandbox SMS row is not also queued. */
    private bool $memberNoticed = false;

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock, private readonly ?PayoutAccountResolver $resolver = null)
    {
        $this->warden = new Warden($workspaceId, $clock, null, $resolver);
    }

    /**
     * @param  array<string, mixed>  $input  `resolve` only: {buyer, seller, carrier, platform, confirm_new_account[]}
     * @return array<string, mixed> the stored result of the event
     *
     * @throws UnauthorizedActorException
     * @throws IllegalTransitionException
     * @throws AllocationMismatchException
     * @throws UnconfirmedPayoutAccountException
     * @throws WardenTamperException after the deal has been moved to dispute
     */
    public function apply(int $dealId, EscrowEvent $event, string $actorRole, string $key, array $input = [], ?int $actorUserId = null): array
    {
        try {
            return DB::transaction(fn (): array => $this->attempt($dealId, $event, $actorRole, $key, $input, $actorUserId));
        } catch (WardenTamperException $e) {
            $this->recordBlocked($dealId, $key, $e);

            throw $e;
        }
    }

    /**
     * A person's event (R22.2, R22.10): the role was decided by PartyGate from the member's party records, and the member's
     * id is written beside it on the event row.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function applyAsPerson(int $dealId, EscrowEvent $event, string $actorRole, int $actorUserId, string $key, array $input = []): array
    {
        // R27.2: a deadline that has passed is applied first, then the person's event meets the resulting state.
        (new DeadlineSweeper($this->clock, $this->resolver))->sweepDealsAt($this->workspaceId, $this->clock, [$dealId], 1);

        return $this->apply($dealId, $event, $actorRole, $key, $input, $actorUserId);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function attempt(int $dealId, EscrowEvent $event, string $actorRole, string $key, array $input, ?int $actorUserId = null): array
    {
        $row = $this->lockDeal($dealId);
        TransitionTable::authorize($event, $actorRole);

        $stored = $this->storedEvent($key);
        if ($stored !== null) {
            return $stored;
        }

        $state = DealState::from((string) $row->state);
        $target = TransitionTable::target($state, $event);
        $deal = Deal::find($this->workspaceId, $dealId) ?? throw new RuntimeException("deal {$dealId} vanished");
        $draft = DB::table('warden_drafts')->where('id', $deal->draftId)->first();
        /** @var array<string, mixed> $payload */
        $payload = $draft === null ? [] : json_decode((string) $draft->payload, true, 512, JSON_THROW_ON_ERROR);

        $kobo = new Kobo($this->workspaceId, $this->clock);
        $meta = null;
        $plan = null;
        $profile = ExecuteProfile::Standard;
        $confirmed = [];

        if ($event === EscrowEvent::Resolve) {
            $profile = ExecuteProfile::Resolver;
            $remaining = $kobo->snapshot($dealId)['remaining'];
            [$plan, $confirmed, $meta] = $this->resolvePlan($deal, $payload, $remaining, $input);
        } elseif (in_array($event->value, self::PLANNED, true)) {
            $remaining = $kobo->snapshot($dealId)['remaining'];
            $plan = PayoutPlanner::plan($state, $event->value, new PlanInput($this->planPayload($deal, $payload), $remaining));
            $plan = new MoneyPlan(
                array_values(array_filter($plan->captures, fn (array $c): bool => $c['amount_minor'] > 0)),
                $plan->refundMinor, $plan->refundRef, $plan->freezeMinor, $plan->releaseFrozen,
            );
        }

        if ($plan !== null && ($plan->captures !== [] || $plan->refundMinor > 0 || $plan->freezeMinor > 0 || $plan->releaseFrozen)) {
            $this->warden->execute($deal, $plan, $key, $profile, $confirmed);
        }

        $result = $this->transition($deal, $state, $target, $event, $actorRole, $key, $meta, $actorUserId);
        if ($event === EscrowEvent::Arrive && ! $this->memberNoticed) {
            (new SimulatedSmsGateway($this->workspaceId, $this->clock))->queue($deal->id, 'buyer', self::ARRIVAL_SMS);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>
     */
    private function transition(Deal $deal, DealState $from, DealState $to, EscrowEvent $event, string $actorRole, string $key, ?array $meta, ?int $actorUserId = null): array
    {
        $this->memberNoticed = false;
        $now = $this->clock->now();
        [$kind, $at] = DeadlineRules::on($to, $now, $deal->windows);
        DB::table('escrow_deals')->where('id', $deal->id)->update([
            'state' => $to->value,
            'deadline_kind' => $kind,
            'deadline_at' => $at?->toIso8601String(),
            'version' => $deal->version + 1,
            'updated_at' => $now->toIso8601String(),
        ]);

        $result = ['deal_id' => $deal->id, 'event' => $event->value, 'from' => $from->value, 'to' => $to->value];
        DB::table('escrow_events')->insert([
            'workspace_id' => $this->workspaceId,
            'deal_id' => $deal->id,
            'from_state' => $from->value,
            'to_state' => $to->value,
            'event' => $event->value,
            'actor_role' => $actorRole,
            'actor_user_id' => $actorUserId,
            'idempotency_key' => $key,
            'result' => json_encode($result, JSON_THROW_ON_ERROR),
            'meta' => $meta === null ? null : json_encode($meta, JSON_THROW_ON_ERROR),
            'created_at' => $now->toIso8601String(),
        ]);
        $this->memberNoticed = DealNotices::write($deal, $event, $this->clock);

        return $result;
    }

    /**
     * The resolver's allocation as a plan (design 6.4): integer kobo, exact sum, payees whose account changed need a confirmation.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $input
     * @return array{0: MoneyPlan, 1: list<string>, 2: array<string, mixed>}
     */
    private function resolvePlan(Deal $deal, array $payload, int $remaining, array $input): array
    {
        $alloc = [];
        foreach (['buyer', 'seller', 'carrier', 'platform'] as $part) {
            $v = $input[$part] ?? null;
            if (! is_int($v) || $v < 0) {
                throw new AllocationMismatchException("'{$part}' must be a whole number of kobo, zero or more");
            }
            $alloc[$part] = $v;
        }
        $sum = array_sum($alloc);
        if ($sum !== $remaining) {
            $diff = $sum - $remaining;
            throw new AllocationMismatchException("the allocation is {$sum} kobo but {$remaining} remain (off by {$diff})");
        }

        $confirmed = array_values(array_filter((array) ($input['confirm_new_account'] ?? []), 'is_string'));
        $approved = is_array($payload['payout_accounts'] ?? null) ? $payload['payout_accounts'] : [];
        $accounts = [];
        $used = [];
        foreach (['seller', 'carrier'] as $role) {
            if ($alloc[$role] === 0 || ! isset($approved[$role]) || $this->resolver === null) {
                continue;
            }
            $live = $this->resolver->fingerprint((string) $deal->id, $role);
            if ($live === (string) $approved[$role]) {
                continue;
            }
            if (! in_array($role, $confirmed, true)) {
                throw new UnconfirmedPayoutAccountException($role);
            }
            $accounts[$role] = ['old' => (string) $approved[$role], 'new' => $live];
            $used[] = $role;
        }

        $planPayload = $this->planPayload($deal, $payload);
        $parties = $planPayload['parties'];
        $captures = [];
        foreach (['seller', 'carrier', 'platform'] as $role) {
            if ($alloc[$role] > 0) {
                $captures[] = ['role' => $role, 'ref' => $role === 'platform' ? 'platform' : (string) $parties[$role], 'amount_minor' => $alloc[$role]];
            }
        }

        $meta = ['allocation' => $alloc, 'confirmed' => $used, 'accounts' => $accounts];
        $draft = DB::table('warden_approvals')->where('draft_id', $deal->draftId)->first();
        if ($draft !== null && ! hash_equals((string) $draft->approved_hash, Canonical::hash($payload))) {
            $meta['payload_hash_mismatch'] = ['approved' => (string) $draft->approved_hash, 'current' => Canonical::hash($payload)];
        }

        return [new MoneyPlan($captures, $alloc['buyer'], $alloc['buyer'] > 0 ? $parties['approver'] : null, 0, true), $used, $meta];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function planPayload(Deal $deal, array $payload): array
    {
        $total = $payload['total_minor'] ?? null;
        if (! is_int($total)) {
            throw new PayoutPlanException('The payload has no integer total_minor.');
        }
        $carrier = is_int($payload['carrier_fee_minor'] ?? null) ? $payload['carrier_fee_minor'] : 0;
        $item = is_array($payload['item'] ?? null) && is_int($payload['item']['amount_minor'] ?? null) ? $payload['item']['amount_minor'] : $total - $carrier;
        $parties = is_array($payload['parties'] ?? null) ? $payload['parties'] : [];

        return array_replace($payload, [
            'item' => ['amount_minor' => $item],
            'carrier_fee_minor' => $carrier,
            'return_fee_minor' => is_int($payload['return_fee_minor'] ?? null) ? $payload['return_fee_minor'] : $carrier,
            'platform_fee_minor' => is_int($payload['platform_fee_minor'] ?? null) ? $payload['platform_fee_minor'] : 0,
            'parties' => [
                'seller' => is_string($parties['seller'] ?? null) ? $parties['seller'] : "seller:{$deal->id}",
                'carrier' => is_string($parties['carrier'] ?? null) ? $parties['carrier'] : "carrier:{$deal->id}",
                'approver' => Warden::payerReference($this->workspaceId, $deal->draftId),
            ],
        ]);
    }

    /** Step 8: the attempt rolled back; now freeze what is left, move to dispute and clear the deadline, once. */
    private function recordBlocked(int $dealId, string $key, WardenTamperException $e): void
    {
        DB::transaction(function () use ($dealId, $key, $e): void {
            $row = $this->lockDeal($dealId);
            $state = DealState::from((string) $row->state);
            if (! $state->holdsMoney()) {
                return;
            }
            $blockedKey = "blocked:{$dealId}:{$state->value}:{$key}";
            if ($this->storedEvent($blockedKey) !== null) {
                return;
            }
            $kobo = new Kobo($this->workspaceId, $this->clock);
            $remaining = $kobo->snapshot($dealId)['remaining'];
            if ($remaining > 0) {
                $kobo->freeze($dealId, $remaining, "{$blockedKey}:freeze");
            }
            $deal = Deal::find($this->workspaceId, $dealId) ?? throw new RuntimeException("deal {$dealId} vanished");
            $this->transition($deal, $state, TransitionTable::target($state, EscrowEvent::PaymentBlocked), EscrowEvent::PaymentBlocked, 'system', $blockedKey, [
                'check' => $e->check, 'reason' => $e->getMessage(), 'frozen_minor' => $remaining,
            ]);
        });
    }

    /**
     * Push the running deadline later (an app's own window rule, e.g. one counted from a tenancy start, or a one-time
     * extension the buyer asked for). Never earlier, never a different kind: a deadline that has passed or changed kind
     * is the sweeper's, not the caller's. No money moves and no state changes, so no event row is written.
     *
     * @throws \DomainException when the deal has no running deadline of that kind, or $at is not later than it
     */
    public function moveDeadline(int $dealId, string $kind, CarbonImmutable $at): void
    {
        DB::transaction(function () use ($dealId, $kind, $at): void {
            $row = $this->lockDeal($dealId);
            $now = $this->clock->now();
            if ($row->deadline_kind !== $kind || $row->deadline_at === null || ! $now->lessThan(CarbonImmutable::parse($row->deadline_at))) {
                throw new \DomainException("deal {$dealId} has no running {$kind} deadline to move");
            }
            if (! $at->greaterThan(CarbonImmutable::parse($row->deadline_at))) {
                throw new \DomainException("a {$kind} deadline only moves later");
            }
            DB::table('escrow_deals')->where('id', $dealId)->update([
                'deadline_at' => $at->toIso8601String(), 'version' => (int) $row->version + 1, 'updated_at' => $now->toIso8601String(),
            ]);
        });
    }

    private function lockDeal(int $dealId): object
    {
        return DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first()
            ?? throw new RuntimeException("deal {$dealId} not found in this workspace");
    }

    /** @return array<string, mixed>|null */
    private function storedEvent(string $key): ?array
    {
        $row = DB::table('escrow_events')->where('workspace_id', $this->workspaceId)->where('idempotency_key', $key)->first();

        return $row === null ? null : json_decode((string) $row->result, true, 512, JSON_THROW_ON_ERROR);
    }
}
