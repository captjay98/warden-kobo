<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use WardenKobo\Escrow\DealState;
use WardenKobo\Testing\PlainWordsConsistency;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Ui\NoLookScanner;

// 10A.2 (R19.6, R19.8): WaybillSafe's language files against the planner (9A.7) and the next-step resolver (9A.12).

it('every amount in WaybillSafe\'s outcomes matches the planner legs, for both reference deals and the odd-kobo case', function () {
    expect(PlainWordsConsistency::violations())->toBe([]);
});

it('every state x role has either a next step with its sentence or the nothing sentence', function () {
    $roles = ['buyer', 'seller', 'carrier', 'origin', 'resolver'];
    foreach (DealState::cases() as $state) {
        foreach ($roles as $role) {
            $step = NextStepResolver::forState($state, $role, CarbonImmutable::parse('2026-11-17T12:00:00Z'));
            $key = $step === null ? 'next.nothing' : $step->textKey;
            expect(__($key))->not->toBe($key, "{$state->value}/{$role}");
        }
    }
});

it('the reference sentence for the vendor on release is ₦147,750', function () {
    $payload = \WardenKobo\Warden\Warden::previewPayload(['parties' => ['approver' => 'b', 'seller' => 's', 'carrier' => 'c'], 'item' => ['description' => 'x', 'amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'fee_bps' => 150, 'payout_accounts' => []]);
    $s = \WardenKobo\Escrow\PlainWords::for(\WardenKobo\Escrow\PayoutPlanner::projectDraft($payload, 'release'), 'seller', 'release');

    expect($s[0]->text)->toBe('You receive ₦147,750');
});

it('language files hold no emoji and no look value', function () {
    expect(\WardenKobo\Ui\EmojiLint::scanDirectory(lang_path()))->toBe([])
        ->and(NoLookScanner::scanDirectory(lang_path()))->toBe([]);
});
