<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

use RuntimeException;
use WardenKobo\Escrow\Breakdown;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Escrow\OutcomeExplainer;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Escrow\PlanInput;
use WardenKobo\Money\NairaInput;
use WardenKobo\Warden\Warden;

/**
 * The consistency check of design 18.5, reusable by each app against its own `lang/en/outcomes.php`
 * (register it as a translation namespace, or pass null to use the app's own file).
 *
 * For every row of 6.3, both reference deals and the odd-kobo case, and every viewer role, the sentences and breakdown rows
 * must carry exactly the legs of the plan: every leg that pays the viewer appears, every amount in a line is a leg or a
 * stated total, and no other amount appears.
 */
final class PlainWordsConsistency
{
    private const VIEWERS = ['buyer', 'seller', 'carrier'];

    /** @return array<string, array{int, int, int}> label => [item, carrier fee, fee bps] */
    private const DEALS = [
        'reference-A' => [15_000_000, 500_000, 150],
        'reference-B' => [18_200_000, 500_000, 0],
        'odd-kobo' => [15_000_100, 500_000, 150],
    ];

    /** @return list<string> human-readable violations; empty when consistent */
    public static function violations(?string $namespace = null): array
    {
        $out = [];
        foreach (self::DEALS as $label => [$item, $carrier, $bps]) {
            $payload = Warden::previewPayload([
                'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
                'item' => ['description' => 'x', 'amount_minor' => $item],
                'carrier_fee_minor' => $carrier, 'fee_bps' => $bps, 'payout_accounts' => [],
            ]);
            $total = $payload['total_minor'];
            $cases = [
                'release' => PayoutPlanner::plan(DealState::Arrived, 'release', new PlanInput($payload, $total)),
                'pickup_expired' => PayoutPlanner::plan(DealState::Arrived, 'pickup_expired', new PlanInput($payload, $total)),
                'cancel' => PayoutPlanner::plan(DealState::Funded, 'cancel', new PlanInput($payload, $total)),
                'dispatch_expired' => PayoutPlanner::plan(DealState::Funded, 'dispatch_expired', new PlanInput($payload, $total)),
                'reject_parcel' => PayoutPlanner::plan(DealState::Arrived, 'reject_parcel', new PlanInput($payload, $total)),
                'dispute' => PayoutPlanner::plan(DealState::Arrived, 'dispute', new PlanInput($payload, $total)),
                'return_expired' => PayoutPlanner::plan(DealState::RejectedInReturnTransit, 'return_expired', new PlanInput($payload, $item)),
                'seller_confirm' => PayoutPlanner::plan(DealState::ReturnAtOrigin, 'seller_confirm', new PlanInput($payload, $item)),
                'collection_expired' => PayoutPlanner::plan(DealState::ReturnAtOrigin, 'collection_expired', new PlanInput($payload, $item)),
                'reject_returned' => PayoutPlanner::projectDraft($payload, 'reject_returned'),
                'reject_not_returned' => PayoutPlanner::projectDraft($payload, 'reject_not_returned'),
            ];
            $held = ['return_expired' => $item, 'seller_confirm' => $item, 'collection_expired' => $item];
            // Third surface (design 19.7): the explainer's sentences and naira-text amounts against the same plans.
            foreach (self::VIEWERS as $viewer) {
                foreach (OutcomeExplainer::forPayload($payload, $viewer, $namespace) as $outcome => $explained) {
                    $legs = PlainWords::legsFor(PayoutPlanner::projectDraft($payload, $outcome), $viewer);
                    $said = [];
                    foreach ($explained['sentences'] as $text) {
                        array_push($said, ...self::amounts($text));
                    }
                    $structured = array_map(fn (array $a): int => NairaInput::parse($a['amount_naira']), $explained['amounts']);
                    sort($said);
                    sort($structured);
                    $expected = $legs;
                    sort($expected);
                    if ($said !== $expected || $structured !== $expected) {
                        $out[] = "{$label}/explain/{$outcome}/{$viewer}: explainer says [".implode(',', $said).'] and ['.implode(',', $structured).'] but the legs are ['.implode(',', $expected).']';
                    }
                }
            }
            foreach ($cases as $event => $plan) {
                $expected = $held[$event] ?? $total;
                if ($plan->total() + $plan->freezeMinor !== $expected) {
                    $out[] = "{$label}/{$event}: the plan moves ".($plan->total() + $plan->freezeMinor)." kobo but the hold is {$expected}";
                }
                foreach (self::VIEWERS as $viewer) {
                    array_push($out, ...self::check("{$label}/{$event}/{$viewer}", $plan, $viewer, $event, $namespace));
                }
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function check(string $where, MoneyPlan $plan, string $viewer, string $event, ?string $namespace): array
    {
        $bad = [];
        $legs = PlainWords::legsFor($plan, $viewer);
        try {
            $sentences = PlainWords::for($plan, $viewer, $event, $namespace);
            $rows = Breakdown::rows($plan, $viewer, $namespace);
        } catch (RuntimeException $e) {
            return ["{$where}: {$e->getMessage()}"];
        }

        $remaining = $legs;
        foreach ($sentences as $s) {
            $found = array_search($s->amountMinor, $remaining, true);
            if ($found === false) {
                $bad[] = "{$where}: sentence amount {$s->amountMinor} is in no leg";
            } else {
                unset($remaining[$found]);
            }
            if (self::amounts($s->text) !== [$s->amountMinor]) {
                $bad[] = "{$where}: text '{$s->text}' does not show exactly {$s->amountMinor} kobo";
            }
        }
        if ($remaining !== []) {
            $bad[] = "{$where}: a leg paying the viewer has no sentence";
        }

        $platform = array_sum(PlainWords::legsFor($plan, 'platform'));
        $allowed = array_filter([$plan->total() + $plan->freezeMinor, $platform > 0 ? $platform : null, array_sum($legs) > 0 ? array_sum($legs) : null]);
        foreach ($rows as $r) {
            if (self::amounts($r->text) !== [$r->amountMinor] || ! in_array($r->amountMinor, $allowed, true)) {
                $bad[] = "{$where}: breakdown row '{$r->text}' does not match the plan";
            }
        }

        return $bad;
    }

    /** @return list<int> every ₦ amount in the text, in kobo */
    private static function amounts(string $text): array
    {
        preg_match_all('/₦[\d,]+(?:\.\d{2})?/u', $text, $m);

        return array_map(fn (string $a): int => NairaInput::parse($a), $m[0]);
    }
}
