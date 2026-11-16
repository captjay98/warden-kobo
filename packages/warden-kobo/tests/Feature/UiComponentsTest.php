<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use WardenKobo\Escrow\DealState;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Ui\NoLookScanner;
use WardenKobo\Warden\Canonical;

// 9A.9 (R19.5, R19.8, R19.11, design 18.6, 18.7), 9A.12 and the 9A.5 inspector check.

beforeEach(fn () => app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang'));

it('code-card groups the digits with a spoken label and hides the visual digits', function () {
    $html = Blade::render('<x-wk::code-card kind="release" code="4813" label="Release code" />');

    expect($html)->toContain('aria-label="Release code: 4, 8, 1, 3"')->toContain('role="group"')
        ->and(substr_count($html, 'aria-hidden="true"'))->toBeGreaterThanOrEqual(4)
        ->and($html)->toContain('Release code')->toContain('href="#i-check"');
});

it('code-card tells Reject apart by text and icon, not colour alone', function () {
    $html = Blade::render('<x-wk::code-card kind="reject" code="0275" label="Reject code" />');

    expect($html)->toContain('aria-label="Reject code: 0, 2, 7, 5"')->toContain('Reject code')->toContain('href="#i-x"');
});

it('code-card refuses anything but four digits', function () {
    Blade::render('<x-wk::code-card kind="release" code="48" label="x" />');
})->throws(\Illuminate\View\ViewException::class);

it('countdown is a timer, not a live region, and shows the time left', function () {
    $now = CarbonImmutable::parse('2026-11-15T12:00:00Z');
    $html = Blade::render('<x-wk::countdown :until="$until" :now="$now" />', ['until' => $now->addHours(47)->addMinutes(30), 'now' => $now]);

    expect($html)->toContain('role="timer"')->not->toContain('aria-live')->toContain('47h 30m');
});

it('countdown past its time says it is due', function () {
    $now = CarbonImmutable::parse('2026-11-15T12:00:00Z');

    expect(Blade::render('<x-wk::countdown :until="$u" :now="$now" />', ['u' => $now->subMinute(), 'now' => $now]))->toContain('due now');
});

it('inspector prints the full hash and the fingerprint is its first and last 8 characters', function () {
    $hash = Canonical::hash(['total_minor' => 15_500_000]);
    $inspector = Blade::render('<x-wk::warden-inspector :inspection="$i" />', ['i' => ['payload_hash' => $hash, 'approved_hash' => $hash, 'checks' => [['label' => 'Payload unchanged', 'ok' => true], ['label' => 'Payout account unchanged', 'ok' => false]]]]);
    $fingerprint = Blade::render('<x-wk::fingerprint :hash="$h" />', ['h' => $hash]);

    expect($inspector)->toContain($hash)->toContain('Payload unchanged')->toContain('Payout account unchanged')
        ->and($inspector)->toContain('Done')->toContain('Blocked');
    $short = Canonical::shortHash($hash);
    expect($fingerprint)->toContain($short)
        ->and(str_replace(' ', '', $short))->toBe(substr($hash, 0, 8).'...'.substr($hash, -8));
});

it('ledger-tape prints kobo through forLedger, not naira', function () {
    $html = Blade::render('<x-wk::ledger-tape :rows="$rows" />', ['rows' => [['at' => '12:00', 'account' => 'hold:1', 'direction' => 'credit', 'amount_minor' => 15_500_000]]]);

    expect($html)->toContain('15,500,000 kobo')->toContain('hold:1');
});

it('deal-timeline lists each event with from and to states', function () {
    $html = Blade::render('<x-wk::deal-timeline :events="$e" />', ['e' => [['at' => '12:00', 'event' => 'dispatch', 'from' => 'funded', 'to' => 'dispatched']]]);

    expect($html)->toContain('dispatch')->toContain('funded')->toContain('dispatched');
});

it('none of the new package views holds a look value', function () {
    expect(NoLookScanner::scanDirectory(dirname(__DIR__, 2).'/resources'))->toBe([]);
});

it('next-step shows the step and time left, or says nothing is needed', function () {
    $now = CarbonImmutable::parse('2026-11-15T12:00:00Z');
    $step = new NextStepData('next.arrived.buyer', 'buyer', $now->addHours(48));

    $with = Blade::render('<x-wk::next-step :step="$s" :now="$now" namespace="wkfixture" />', ['s' => $step, 'now' => $now]);
    $none = Blade::render('<x-wk::next-step :step="null" :now="$now" namespace="wkfixture" />', ['now' => $now]);

    expect($with)->toContain('Check the parcel, then give a code before')->toContain('48h')
        ->and($none)->toContain('Nothing is needed from you right now.');
});

it('the resolver gives every state x role either a step (with the deal deadline when one runs) or nothing', function () {
    $deadline = CarbonImmutable::parse('2026-11-17T12:00:00Z');
    $steps = 0;
    foreach (DealState::cases() as $state) {
        foreach (['buyer', 'seller', 'carrier', 'origin', 'resolver'] as $role) {
            $step = NextStepResolver::forState($state, $role, $deadline);
            if ($step === null) {
                continue;
            }
            $steps++;
            expect($step->textKey)->toBe("next.{$state->value}.{$role}")->and($step->role)->toBe($role);
            if ($state !== DealState::DisputedPendingResolution && $state !== DealState::Arrived) {
                expect($step->deadlineAt)->not->toBeNull("{$state->value}/{$role}");
            }
        }
    }
    expect($steps)->toBeGreaterThan(8);
});

it('every step the resolver can give has a sentence in the fixture language file', function () {
    foreach (DealState::cases() as $state) {
        foreach (['buyer', 'seller', 'carrier', 'origin', 'resolver'] as $role) {
            $step = NextStepResolver::forState($state, $role, CarbonImmutable::parse('2026-11-17T12:00:00Z'));
            if ($step !== null) {
                expect(app('translator')->has("wkfixture::{$step->textKey}", 'en'))->toBeTrue($step->textKey);
            }
        }
    }
});

it('no step is given in a terminal state', function () {
    foreach (DealState::cases() as $state) {
        if ($state->isTerminal()) {
            foreach (['buyer', 'seller', 'carrier', 'origin', 'resolver'] as $role) {
                expect(NextStepResolver::forState($state, $role, null))->toBeNull();
            }
        }
    }
});

it('inspector shows the origin and the label line escaped (R20.18)', function () {
    $hash = str_repeat('ab', 32);
    $html = Blade::render('<x-wk::warden-inspector :inspection="$i" origin="mcp" :origin-line="$line" />', [
        'line' => 'Drafted by your connected AI (<img src=x onerror=alert(1)>)',
        'i' => ['payload_hash' => $hash, 'approved_hash' => $hash, 'checks' => []],
    ]);

    expect($html)->toContain('Drafted by:')->toContain('your AI')->not->toContain('Origin:')->not->toContain('mcp')->toContain('&lt;img src=x onerror=alert(1)&gt;')->not->toContain('<img src=x');
});


it('inspector leads with a plain fingerprint line and prints the full hash once when it matches', function () {
    $hash = str_repeat('ab', 32);
    $same = Blade::render('<x-wk::warden-inspector :inspection="$i" origin="app" />', ['i' => ['payload_hash' => $hash, 'approved_hash' => $hash, 'checks' => []]]);
    $other = str_repeat('cd', 32);
    $diff = Blade::render('<x-wk::warden-inspector :inspection="$i" origin="app_agent" />', ['i' => ['payload_hash' => $hash, 'approved_hash' => $other, 'checks' => []]]);
    $open = Blade::render('<x-wk::warden-inspector :inspection="$i" />', ['i' => ['payload_hash' => $hash, 'approved_hash' => 'not approved yet', 'checks' => []]]);

    expect($same)->toContain('Approved fingerprint matches')->and(substr_count($same, $hash))->toBe(1)->and($same)->toContain('Drafted by:')->toContain('the app')
        ->and($diff)->toContain('Approved fingerprint does not match')->toContain($hash)->toContain($other)->toContain('the app&#039;s agent')
        ->and($open)->toContain('Not approved yet')->and(substr_count($open, $hash))->toBe(1);
});

it('next-step never ends on a dangling "before" when the step has no deadline yet', function () {
    app('translator')->addLines(['next.arrived.buyer' => 'Check it, then give a code before :when', 'next.arrived.buyer_open' => 'Check it, then give a code'], 'en');
    $now = \Carbon\CarbonImmutable::parse('2026-11-01 12:00:00', 'UTC');
    $open = Blade::render('<x-wk::next-step :step="$s" :now="$now" />', ['s' => new \WardenKobo\Ui\NextStepData('next.arrived.buyer', 'buyer', null), 'now' => $now]);
    $dated = Blade::render('<x-wk::next-step :step="$s" :now="$now" />', ['s' => new \WardenKobo\Ui\NextStepData('next.arrived.buyer', 'buyer', $now->addHours(2)), 'now' => $now]);
    app('translator')->addLines(['next.other.x' => 'Do it before :when'], 'en');
    $fallback = Blade::render('<x-wk::next-step :step="$s" :now="$now" />', ['s' => new \WardenKobo\Ui\NextStepData('next.other.x', 'buyer', null), 'now' => $now]);

    expect($open)->toContain('Check it, then give a code</p>')->not->toContain('before')
        ->and($dated)->toContain('Check it, then give a code before 1 Nov, 14:00')
        ->and($fallback)->toContain('Do it</p>');
});

it('file-picker is a labelled button with the chosen file name announced, and keeps one real file input', function () {
    $html = Blade::render('<x-wk::file-picker id="photo" model="photo" label="Photo of the ticket (JPEG or PNG, up to 5 MB)" />');

    expect($html)->toContain('<input id="photo" class="wk-file__input" type="file" accept="image/jpeg,image/png" wire:model="photo"')
        ->toContain('aria-labelledby="photo-label photo-button"')->toContain('<label for="photo" id="photo-button" class="wk-file__button">')
        ->toContain('Choose photo')->toContain('aria-live="polite"')->toContain('No photo chosen yet')
        ->not->toMatch('/\bmultiple\b/');
});
