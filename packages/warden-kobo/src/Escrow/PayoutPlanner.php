<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\Money;

/**
 * Turns a (state, event) pair into the legs of design 6.3.
 *
 * I = item, C = carrier fee, R = return fee, F = platform fee, S = I - F.
 * The `resolve` row takes its legs from a person and is built by the resolver (task 5.6).
 */
final class PayoutPlanner
{
    public static function plan(DealState $state, string $event, PlanInput $in): MoneyPlan
    {
        $plan = match ([$state, $event]) {
            [DealState::Arrived, 'release'],
            [DealState::Arrived, 'pickup_expired'] => self::payAll($in),
            [DealState::Funded, 'cancel'],
            [DealState::Funded, 'dispatch_expired'],
            [DealState::Arrived, 'reject_no_return'] => self::refundAll($in),
            [DealState::Arrived, 'reject_parcel'],
            [DealState::Arrived, 'dispute'] => self::carrierThenFreezeItem($in),
            [DealState::Dispatched, 'transit_expired'],
            [DealState::ReturnAtOrigin, 'seller_contest'],
            [self::anyHolding($state), 'payment_blocked'] => new MoneyPlan(freezeMinor: $in->remainingMinor),
            [DealState::RejectedInReturnTransit, 'return_expired'] => self::notReturned($in),
            [DealState::ReturnAtOrigin, 'seller_confirm'],
            [DealState::ReturnAtOrigin, 'collection_expired'] => self::returned($in),
            default => throw new PayoutPlanException("No payout plan for event '{$event}' in state '{$state->value}'."),
        };

        $held = Money::kobo($in->remainingMinor);
        if (Money::kobo($plan->total())->add(Money::kobo($plan->freezeMinor))->greaterThan($held)) {
            throw new PayoutPlanException('The plan is larger than the remaining hold.');
        }

        return $plan;
    }

    /**
     * The plan an outcome would post for a payload, before any deal exists (design 18.5). Outcomes: release, cancel,
     * reject_returned (carrier paid both legs, buyer refunded the rest), not_returned (alias reject_not_returned: carrier, then seller and platform from the frozen item).
     * Built from the same planner functions Escrow::apply uses, so what a screen says cannot drift from what posts.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function projectDraft(array $payload, string $outcome): MoneyPlan
    {
        $total = $payload['total_minor'] ?? null;
        if (! is_int($total)) {
            throw new PayoutPlanException('The payload has no integer total_minor.');
        }
        $item = self::item(new PlanInput($payload, $total))->minor();

        return match ($outcome) {
            'release' => self::plan(DealState::Arrived, 'release', new PlanInput($payload, $total)),
            'cancel' => self::plan(DealState::Funded, 'cancel', new PlanInput($payload, $total)),
            'reject_no_return' => self::plan(DealState::Arrived, 'reject_no_return', new PlanInput($payload, $total)),
            'reject_returned' => self::rejectThen($payload, $total, $item, 'seller_confirm', DealState::ReturnAtOrigin),
            'reject_not_returned', 'not_returned' => self::rejectThen($payload, $total, $item, 'return_expired', DealState::RejectedInReturnTransit),
            default => throw new PayoutPlanException("Unknown outcome '{$outcome}'."),
        };
    }

    /** The projection for a funded deal: its approved payload, same outcome names as projectDraft(). */
    public static function project(Deal $deal, string $outcome): MoneyPlan
    {
        $row = DB::table('warden_drafts')->where('id', $deal->draftId)->first();
        if ($row === null) {
            throw new PayoutPlanException("Deal {$deal->id} has no draft.");
        }

        return self::projectDraft(json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR), $outcome);
    }

    /**
     * The parcel is rejected at arrival (carrier fee captured, item frozen), then the second event settles the item.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function rejectThen(array $payload, int $total, int $item, string $event, DealState $then): MoneyPlan
    {
        $first = self::plan(DealState::Arrived, 'reject_parcel', new PlanInput($payload, $total));
        $second = self::plan($then, $event, new PlanInput($payload, $item));

        $paid = [];
        foreach ([...$first->captures, ...$second->captures] as $leg) {
            $key = $leg['role'].'|'.$leg['ref'];
            $paid[$key] = isset($paid[$key])
                ? ['role' => $leg['role'], 'ref' => $leg['ref'], 'amount_minor' => $paid[$key]['amount_minor'] + $leg['amount_minor']]
                : $leg;
        }

        return new MoneyPlan(array_values($paid), $second->refundMinor, $second->refundRef);
    }

    /** `payment_blocked` is valid from every money-holding state; any other state never matches. */
    private static function anyHolding(DealState $state): DealState
    {
        return $state->holdsMoney() ? $state : DealState::Drafted;
    }

    /** release, pickup_expired: seller S, carrier C, platform F. */
    private static function payAll(PlanInput $in): MoneyPlan
    {
        $legs = [self::leg('seller', $in, self::seller($in)), self::leg('carrier', $in, self::carrierFee($in))];
        if (! self::fee($in)->isZero()) {
            $legs[] = self::leg('platform', $in, self::fee($in));
        }

        return new MoneyPlan(captures: $legs);
    }

    /** cancel, dispatch_expired: refund the buyer I + C. */
    private static function refundAll(PlanInput $in): MoneyPlan
    {
        return new MoneyPlan(
            refundMinor: self::item($in)->add(self::carrierFee($in))->minor(),
            refundRef: self::ref($in, 'approver'),
        );
    }

    /** reject_parcel, dispute: capture carrier C, freeze I. */
    private static function carrierThenFreezeItem(PlanInput $in): MoneyPlan
    {
        return new MoneyPlan(
            captures: [self::leg('carrier', $in, self::carrierFee($in))],
            freezeMinor: self::item($in)->minor(),
        );
    }

    /** return_expired: release the frozen item to seller S and platform F. */
    private static function notReturned(PlanInput $in): MoneyPlan
    {
        $legs = [self::leg('seller', $in, self::seller($in))];
        if (! self::fee($in)->isZero()) {
            $legs[] = self::leg('platform', $in, self::fee($in));
        }

        return new MoneyPlan(captures: $legs, releaseFrozen: true);
    }

    /** seller_confirm, collection_expired: carrier gets R, buyer gets I - R. */
    private static function returned(PlanInput $in): MoneyPlan
    {
        $returnFee = self::returnFee($in);

        return new MoneyPlan(
            captures: [self::leg('carrier', $in, $returnFee)],
            refundMinor: self::item($in)->sub($returnFee)->minor(),
            refundRef: self::ref($in, 'approver'),
            releaseFrozen: true,
        );
    }

    /** @return array{role: string, ref: string, amount_minor: int} */
    private static function leg(string $role, PlanInput $in, Money $amount): array
    {
        return [
            'role' => $role,
            'ref' => $role === 'platform' ? 'platform' : self::ref($in, $role),
            'amount_minor' => $amount->minor(),
        ];
    }

    private static function ref(PlanInput $in, string $party): string
    {
        $parties = $in->payload['parties'] ?? null;
        $ref = is_array($parties) ? ($parties[$party] ?? null) : null;
        if (! is_string($ref) || $ref === '') {
            throw new PayoutPlanException("The payload names no '{$party}' party.");
        }

        return $ref;
    }

    private static function item(PlanInput $in): Money
    {
        $item = $in->payload['item'] ?? null;

        return self::amount(is_array($item) ? ($item['amount_minor'] ?? null) : null, 'item.amount_minor');
    }

    private static function carrierFee(PlanInput $in): Money
    {
        return self::amount($in->payload['carrier_fee_minor'] ?? null, 'carrier_fee_minor');
    }

    private static function returnFee(PlanInput $in): Money
    {
        return self::amount($in->payload['return_fee_minor'] ?? null, 'return_fee_minor');
    }

    private static function fee(PlanInput $in): Money
    {
        return self::amount($in->payload['platform_fee_minor'] ?? null, 'platform_fee_minor');
    }

    private static function seller(PlanInput $in): Money
    {
        return self::item($in)->sub(self::fee($in));
    }

    private static function amount(mixed $value, string $name): Money
    {
        if (! is_int($value)) {
            throw new PayoutPlanException("Payload field {$name} must be an integer count of kobo.");
        }

        return Money::kobo($value);
    }
}
