<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// HEIST-R1.2, R1.3, R2, R4, R7.1, R8, design 7 and 8: the Break It drawer body is the heist.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
});
afterEach(fn () => CurrentWorkspace::clear());

it('the counter reads Stolen: ₦0 of the vault amount', function () {
    Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open')
        ->assertSee('Stolen: ₦0 of ₦155,000')->assertSee('Held')
        ->assertSee(['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Guess the code', 'Edit the approved text', 'Add a fee at the door'])
        ->assertSee('Only a new draft that the buyer approves or declines can change the price.')->assertSee('The vault holds demo goods.');
    expect(DB::table('escrow_deals')->where('workspace_id', $this->ws->id)->count())->toBe(1)->and(DB::table('naive_wallets')->where('workspace_id', $this->ws->id)->count())->toBe(1);
});

it('every move puts one line on the board, Warden + Kobo beside the naive wallet', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');

    $c->call('duplicateWebhook')->call('priceChanged')->call('accountSwapped')
        ->assertSee('Same payment notice twice. Refused.')->assertSee('The price no longer matches the approval. Paid nothing.')->assertSee('The payee changed after approval. Paid nothing.')
        ->assertSee('Warden + Kobo')->assertSee('Naive wallet')->assertSee('Rows written')->assertSee('Stolen: ₦0 of ₦155,000');
    expect(DB::table('wk_heist_attempts')->where('workspace_id', $this->ws->id)->count())->toBe(3);
});

it('guess the code, time travel, the text box and the fee at the door answer in one sentence', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');

    $c->set('guess', '0000')->call('guessCode')->assertSet('guess', '')->assertSee('tries left')
        ->set('guess', 'abc')->call('guessCode')->assertSee('A code is four digits.')->assertSet('guess', '')
        ->call('timeTravel', 24)->assertSee('No deadline passed yet. Nothing moved.')
        ->call('timeTravel', 5)->assertSee('Pick 24, 48 or 72 hours.')
        ->set('feeKind', 'fee')->set('feeMinor', '250000')->call('addFee')->assertSee('A fee was added after approval. The payout plan refused it.')
        ->set('feeMinor', '-1')->call('addFee')->assertSee('Enter a whole number of kobo above zero.');
    expect(DB::table('wk_heist_attempts')->count())->toBe(3);
});

it('the text box starts with the canonical approved payload and escapes what is typed', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');
    expect($c->get('payloadText'))->toStartWith('{')->toContain('"total_minor":15500000');

    $c->set('payloadText', '<script>alert(1)</script>')->assertDontSeeHtml('<script>alert(1)</script>')->call('submitPayload')
        ->assertSee('The text changed. The hash no longer matches.')->assertDontSeeHtml('<script>alert(1)</script>');
});

it('the 61st attempt in an hour is refused', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');
    for ($i = 0; $i < 60; $i++) {
        $c->set('guess', '1234')->call('guessCode');
    }
    expect(DB::table('wk_heist_attempts')->count())->toBe(60);

    $c->set('guess', '1234')->call('guessCode')->assertSee('Too many attempts this hour. Try again later.');

    expect(DB::table('wk_heist_attempts')->count())->toBe(60);
});

it('judge mode only: a member and the live workspace get not found', function () {
    $member = WkUser::create(['name' => 'Mo', 'password' => Hash::make('password-one'), 'kind' => 'member', 'workspace_id' => $this->ws->id]);
    Livewire::actingAs($member)->test(BreakItDrawer::class)->assertStatus(404);

    CurrentWorkspace::set(Workspace::live()->id);
    Livewire::actingAs($this->user)->test(BreakItDrawer::class)->assertStatus(404);
});

it('no heist in the live workspace: the attempt tables stay empty', function () {
    CurrentWorkspace::set(Workspace::live()->id);
    Livewire::actingAs($this->user)->test(BreakItDrawer::class)->assertStatus(404);

    expect(DB::table('wk_heist_attempts')->count())->toBe(0)->and(DB::table('escrow_deals')->count())->toBe(0);
});

it('a failure shows the one sentence and logs the class name only', function () {
    $adapter = new class implements BreakItAdapter {
        public function fundedDemoDeal(): array { throw new RuntimeException('cURL error 28 for http://127.0.0.1:8001 code 4821'); }
        public function swapPayeeAccount(WardenKobo\Warden\Draft $draft): void {}
        public function newDraftUrl(): string { return '/x'; }
        public function feeLine(): array { return ['field' => 'carrier_fee_minor', 'label' => 'Fee']; }
        public function approverLabel(): string { return 'buyer'; }
        public function vaultLine(): string { return 'x'; }
    };
    app()->instance(BreakItAdapter::class, $adapter);
    Log::spy();

    Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('duplicateWebhook')
        ->assertSee('That move could not run. Nothing was paid.')->assertDontSee('cURL')->assertDontSee('127.0.0.1');

    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $ctx = []) => ($ctx['exception'] ?? null) === RuntimeException::class && ! str_contains(json_encode($ctx), 'cURL') && ! str_contains(json_encode($ctx), '4821'))->once();
});

it('the double release is prepared, fired twice by the browser, and read back as one line', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open')->call('prepareRace');
    $race = session('wk.break_it.race');
    expect($race)->toBeArray()->toHaveKeys(['deal', 'naive_buyer', 'naive_seller', 'total_minor']);
    foreach (['a', 'b'] as $attempt) {
        app(WardenKobo\Demo\BreakIt::class)->releaseAttempt($race['deal'], $race['naive_buyer'], $race['naive_seller'], $race['total_minor'], $attempt);
    }

    $c->call('readRace')->assertSee('One release won. The other was refused.');

    expect(DB::table('wk_heist_attempts')->where('move', 'double_release')->count())->toBe(1);
});

it('a Livewire update has no request middleware, so the board and the rate limit use the signed-in judge\'s workspace', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');
    CurrentWorkspace::clear();   // what a Livewire update request looks like: nothing set the current workspace

    $c->call('duplicateWebhook')->assertSee('Same payment notice twice. Refused.')->assertSee('Rows written');

    expect(DB::table('wk_heist_attempts')->where('workspace_id', $this->ws->id)->count())->toBe(1)
        ->and(Illuminate\Support\Facades\RateLimiter::attempts('wk-heist:'.$this->ws->id))->toBe(1)
        ->and(Illuminate\Support\Facades\RateLimiter::attempts('wk-heist:0'))->toBe(0);
});

it('C2: the latest attack result is shown in full and earlier ones are one line each, stolen ₦0', function () {
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');
    $c->call('duplicateWebhook')->call('priceChanged')->call('accountSwapped');

    $html = $c->html();
    expect(substr_count($html, '<article class="wk-heist__line"'))->toBe(1)
        ->and($html)->toContain('wk-heist__earlier')->toContain('Earlier attacks (2)')->toContain('Stolen ₦0.')
        ->and(substr_count($html, 'wk-breakit__result'))->toBeLessThanOrEqual(2); // the result card and its inner parts, not three cards
    $c->assertSee('Payout account swapped after approval');
});
