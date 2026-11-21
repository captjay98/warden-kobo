<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use WardenKobo\Escrow\DeadlineRules;
use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Escrow\Sentence;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Warden\Warden;

/**
 * The deal-rules text (design 19.7), generated, never hand-written: the TransitionTable walked row by row, the configured
 * deadline durations, and each outcome's payouts as PlainWords sentences from projectDraft over the app's sample.
 * Change a duration or a fee and the text changes; that is the drift test. Pure: it reads config and writes nothing.
 * It lives outside src/Mcp, like the other read-only queries, so MCP code reaches it without touching the engine.
 */
final class DealRules
{
    private const DEADLINE_WORDS = [
        'dispatch' => [DealState::Funded, 'to dispatch'],
        'transit' => [DealState::Dispatched, 'in transit'],
        'pickup' => [DealState::Arrived, 'to pick up, from when the arrival message is delivered'],
        'return' => [DealState::RejectedInReturnTransit, 'to bring it back'],
        'collection' => [DealState::ReturnAtOrigin, 'to collect it'],
    ];

    /** @param array{item_minor: int, carrier_fee_minor: int, fee_bps: int} $sample */
    public static function build(array $sample, ?string $namespace = null): string
    {
        $lines = ['# Deal rules', '', 'Generated from the state machine, the configured deadlines and the payout planner.', ''];

        $lines[] = '## Transitions';
        $lines[] = '';
        $lines[] = '| from | event | who acts | to |';
        $lines[] = '|---|---|---|---|';
        foreach (TransitionTable::rows() as $row) {
            foreach ($row->from as $from) {
                foreach ($row->events as $event) {
                    $lines[] = "| {$from->value} | {$event->value} | ".implode(' or ', TransitionTable::actorsFor($event))." | {$row->to->value} |";
                }
            }
        }

        $lines[] = '';
        $lines[] = '## Deadlines';
        $lines[] = '';
        foreach (self::DEADLINE_WORDS as $kind => [$state, $words]) {
            $b = DealWindows::bounds($kind);
            $note = $b === null ? '(fixed)' : "(default; a deal may set {$b['min']} to {$b['max']} hours)";
            $lines[] = "- {$state->value}: ".DeadlineRules::hours($kind)." hours {$words} {$note}";
        }
        $lines[] = '- disputed_pending_resolution: no deadline; a person decides';
        $lines[] = 'Each deal carries its own approved windows.';

        $payload = Warden::previewPayload([
            'parties' => ['approver' => 'buyer', 'proposer' => 'seller', 'seller' => 'seller', 'carrier' => 'carrier'],
            'item' => ['description' => 'sample', 'amount_minor' => $sample['item_minor']],
            'carrier_fee_minor' => $sample['carrier_fee_minor'], 'fee_bps' => $sample['fee_bps'], 'payout_accounts' => [],
        ]);
        $lines[] = '';
        $lines[] = '## Payouts for the sample deal';
        foreach (['release', 'cancel', 'reject_returned', 'not_returned'] as $outcome) {
            $plan = PayoutPlanner::projectDraft($payload, $outcome);
            $lines[] = '';
            $lines[] = "### {$outcome}";
            foreach (['buyer', 'seller', 'carrier'] as $role) {
                $said = array_map(fn (Sentence $s): string => $s->text, PlainWords::forOrNothing($plan, $role, $outcome, $namespace));
                $lines[] = "- {$role}: ".implode('; ', $said);
            }
        }

        return implode("\n", $lines)."\n";
    }
}
