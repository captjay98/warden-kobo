<?php

declare(strict_types=1);

use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Queries\DealRules;
use WardenKobo\Mcp\Resources\DealRulesResource;

// 9B.10 (R20.11, design 19.7): the deal-rules text is generated from the table, the durations and the planner, so it cannot drift.

beforeEach(fn () => app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang'));

function wkSample(int $bps = 150): array
{
    return ['item_minor' => 15_000_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => $bps];
}

it('lists every TransitionTable row: from, event, who acts, to', function () {
    $text = DealRules::build(wkSample(), 'wkfixture');

    foreach (TransitionTable::rows() as $row) {
        foreach ($row->from as $from) {
            foreach ($row->events as $event) {
                $who = implode(' or ', TransitionTable::actorsFor($event));
                expect($text)->toContain("| {$from->value} | {$event->value} | {$who} | {$row->to->value} |");
            }
        }
    }
});

it('states the configured deadlines, and a changed duration changes the text', function () {
    $before = DealRules::build(wkSample(), 'wkfixture');
    expect($before)->toContain('funded: 24 hours to dispatch')->toContain('dispatched: 72 hours in transit');

    config()->set('warden-kobo.deadlines.transit', 36);
    $after = DealRules::build(wkSample(), 'wkfixture');

    expect($after)->toContain('dispatched: 36 hours in transit')->and($after)->not->toBe($before);
});

it('states the payouts from the planner, and a changed fee changes the payout lines', function () {
    $with = DealRules::build(wkSample(150), 'wkfixture');
    $without = DealRules::build(wkSample(0), 'wkfixture');

    expect($with)->toContain('You receive ₦147,750')->and($without)->toContain('You receive ₦150,000')->and($with)->not->toBe($without);
});

it('wraps the text as an MCP resource with markdown and the rules uri', function () {
    $r = new DealRulesResource('wkfixture', wkSample(), 'wk://deal-rules');

    expect($r->uri())->toBe('wk://deal-rules')->and($r->mimeType())->toBe('text/markdown')
        ->and((string) $r->text())->toContain('# Deal rules');
});
