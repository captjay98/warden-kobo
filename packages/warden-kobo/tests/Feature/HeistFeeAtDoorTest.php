<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Rig;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// HEIST-R3.7, R3.8, design 3: a fee or amount raised after approval cannot be paid; only a new draft can change the price.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    $this->rig = Rig::arm();
});
afterEach(fn () => CurrentWorkspace::clear());

it('an added fee on the old approval writes zero rows', function (string $kind, string $reply) {
    $before = $this->rig->entries();

    $line = $this->heist->run($this->rig, 'fee_at_door', ['kind' => $kind, 'minor' => '250000']);

    expect($line['reply'])->toBe($reply)->and($line['rows_written'])->toBe(0)->and($line['stolen_minor'])->toBe(0)->and($line['vault_minor'])->toBe(15_500_000)
        ->and($line['naive_took_minor'])->toBeGreaterThan(15_500_000)->and($this->rig->entries())->toBe($before)->and($this->rig->state())->toBeIn(['arrived', 'disputed_pending_resolution']);
})->with([['fee', 'A fee was added after approval. The payout plan refused it.'], ['amount', 'The amount was raised after approval. The payout plan refused it.']]);

it('a raise the hold cannot cover is refused by the payout plan and says so', function () {
    $line = $this->heist->run($this->rig, 'fee_at_door', ['kind' => 'amount', 'minor' => '900000000']);

    expect($line['reply'])->toBe('The amount was raised after approval. The payout plan refused it.')->and($line['rows_written'])->toBe(0)->and($line['stolen_minor'])->toBe(0)
        ->and($line['naive_minor'])->toBe((int) DB::table('naive_wallets')->where('id', $this->rig->naiveWallet)->value('balance_minor'));
});

it('the reply is the one path sentence', function () {
    $door = $this->heist->feeDoor();

    expect($door)->toBe(['sentence' => 'Only a new draft that the buyer approves or declines can change the price.', 'url' => '/deals/new', 'label' => 'Carrier fee']);
});

it('the path sentence names the approver the app labels, not a role of the package', function () {
    app()->instance(BreakItAdapter::class, new class(app(PayoutAccountResolver::class)) extends DemoAdapter {
        public function approverLabel(): string
        {
            return 'farmer';
        }
    });

    expect(app(Heist::class)->feeDoor()['sentence'])->toBe('Only a new draft that the farmer approves or declines can change the price.');
});

it('no revise-after-approval route exists', function () {
    $names = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => strtolower($r->uri().' '.($r->getName() ?? '')))->implode("\n");

    expect($names)->not->toContain('revise')->and($names)->not->toContain('amend')
        ->and(collect(get_class_methods(Warden::class))->map('strtolower')->filter(fn ($m) => str_contains($m, 'revise') || str_contains($m, 'amend'))->all())->toBe([]);
});

it('a new draft has a different hash', function () {
    $payload = $this->rig->draft()->payload;
    $payload['carrier_fee_minor'] += 250_000;

    $new = app(Engine::class)->warden()->draft(Warden::previewPayload($payload), 'seller:1');

    expect($new->payloadHash)->not->toBe($this->rig->draft()->payloadHash)->and($new->id)->not->toBe($this->rig->draftId)
        ->and(DB::table('warden_approvals')->where('draft_id', $new->id)->exists())->toBeFalse();
});

it('refuses a value that is not a whole number of kobo above zero', function () {
    foreach (['', '0', '-5', '1.5', 'abc', '99999999999999999'] as $bad) {
        expect(fn () => $this->heist->run($this->rig, 'fee_at_door', ['kind' => 'fee', 'minor' => $bad]))->toThrow(InvalidMoveInput::class);
    }
    expect(fn () => $this->heist->run($this->rig, 'fee_at_door', ['kind' => 'tip', 'minor' => '5']))->toThrow(InvalidMoveInput::class)
        ->and(DB::table('wk_heist_attempts')->count())->toBe(0);
});
