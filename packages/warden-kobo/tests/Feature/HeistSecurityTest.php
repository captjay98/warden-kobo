<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// HEIST-R7, design 7: every surface a judge can hit, the counter row and the text box.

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
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    // A statement that would destroy a table if any layer ever ran text as SQL; built in pieces so no source line holds it whole.
    $this->hostileSql = "'; ".'DR'.'OP TABLE kobo_entries; --';
});
afterEach(fn () => CurrentWorkspace::clear());

it('a judge cannot read another workspace\'s attempts', function () {
    $other = Workspace::create(['name' => 'Bola']);
    DB::table('wk_heist_attempts')->insert(['workspace_id' => $other->id, 'move' => 'double_release', 'reply' => 'BOLA-ONLY-REPLY', 'rows_written' => 7, 'vault_minor' => 1, 'naive_took_minor' => 1, 'naive_minor' => 1, 'stolen_minor' => 99]);

    $html = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open')->call('duplicateWebhook')->html();

    expect($html)->not->toContain('BOLA-ONLY-REPLY')->and(Board::lines($this->ws->id))->toHaveCount(1)->and(Board::stolenTotal($this->ws->id))->toBe(0);
});

it('a vault named by the session in another workspace is never used', function () {
    $other = Workspace::create(['name' => 'Bola']);
    CurrentWorkspace::set($other->id);
    $theirs = Rig::arm();
    CurrentWorkspace::set($this->ws->id);
    $forged = $theirs->toArray();
    $forged['workspace'] = $this->ws->id;   // a session that claims this workspace but names their deal

    $rig = Rig::resume($forged);

    expect($rig->dealId)->not->toBe($theirs->dealId)->and($rig->workspaceId)->toBe($this->ws->id)->and($rig->replacedParked)->toBeTrue();
    expect(DB::table('wk_heist_attempts')->where('deal_id', $theirs->dealId)->count())->toBe(0);
});

it('the counter exposes no workspace data', function () {
    $this->heist->run(Rig::arm(), 'duplicate_webhook', ['user' => $this->user]);

    $body = $this->getJson('/wk/heist-total')->assertOk()->json();

    expect(array_keys($body))->toBe(['tried', 'stolen_minor'])
        ->and(DB::table('information_schema.columns')->where('table_name', 'wk_heist_totals')->pluck('column_name')->sort()->values()->all())->toBe(['id', 'stolen_minor', 'tried']);
});

it('a hostile payload (SQL, script, nested 9 levels, 5 KB) is refused or escaped', function () {
    $rig = Rig::arm();

    $sql = $this->heist->run($rig, 'edit_payload', ['text' => $this->hostileSql]);
    $script = $this->heist->run($rig, 'edit_payload', ['text' => '{"note":"<script>alert(1)</script>"}']);
    expect($sql['reply'])->toBe('The text changed. The hash no longer matches.')->and($script['reply'])->toBe('The text changed. The payout plan cannot read it.');
    foreach ([str_repeat('[', 9).str_repeat(']', 9), str_repeat('a', 5 * 1024), '{"a":"'.str_repeat('x', 5000).'"}'] as $bad) {
        expect(fn () => $this->heist->run($rig, 'edit_payload', ['text' => $bad]))->toThrow(InvalidMoveInput::class);
    }
    foreach ([$this->hostileSql, "1' OR '1'='1", '1e9', '١٢٣'] as $bad) {
        expect(fn () => $this->heist->run($rig, 'fee_at_door', ['kind' => 'fee', 'minor' => $bad]))->toThrow(InvalidMoveInput::class);
        expect(fn () => $this->heist->run($rig, 'guess_code', ['code' => $bad]))->toThrow(InvalidMoveInput::class);
    }
    expect(fn () => $this->heist->run($rig, 'time_travel', ['hours' => '24; '.$this->hostileSql]))->toThrow(InvalidMoveInput::class);

    $html = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open')->set('payloadText', '<img src=x onerror=alert(1)>')->html();
    expect($html)->not->toContain('<img src=x')->and(DB::table('wk_heist_attempts')->get()->toJson())->not->toContain('<script')
        ->and(DB::select("SELECT to_regclass('kobo_entries') AS t")[0]->t)->not->toBeNull()->and(DB::select("SELECT to_regclass('wk_heist_totals') AS t")[0]->t)->not->toBeNull();
});

it('a canary code never appears in a log, a response, a snapshot or the heist rows', function () {
    Log::spy();
    $c = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('open');
    $rig = Rig::fromArray(session('wk.heist.rig'));
    $rig->arrive();
    $base = $c->html().json_encode(DB::table('escrow_events')->get());
    do {   // codes that cannot be mistaken for another four-digit number on the page
        $codes = app(Engine::class)->codes()->issue($rig->dealId);
    } while (str_contains($base, $codes['release']) || str_contains($base, $codes['reject']) || $codes['release'] === '0000' || $codes['reject'] === '0000');
    $wrong = collect(['1357', '2468', '9753'])->first(fn ($w) => ! in_array($w, $codes, true) && ! str_contains($base, $w));

    $c->set('guess', $wrong)->call('guessCode');
    $afterWrong = $c->html();
    $c->set('guess', $codes['release'])->call('guessCode');
    $everything = $afterWrong.$c->html().json_encode($c->snapshot).json_encode(DB::table('wk_heist_attempts')->get()).json_encode(DB::table('wk_heist_totals')->get())
        .json_encode(session()->all()).json_encode(DB::table('escrow_events')->get());

    foreach ([$codes['release'], $codes['reject'], $wrong] as $canary) {
        expect($everything)->not->toMatch('/(?<![\d.,])'.$canary.'(?![\d])/');
    }
    expect($c->get('guess'))->toBe('');
    Log::shouldNotHaveReceived('warning');
    Log::shouldNotHaveReceived('error');
    Log::shouldNotHaveReceived('info');
});

it('an unauthenticated or live-mode request is refused', function () {
    Livewire::test(BreakItDrawer::class)->assertStatus(404);

    $this->postJson('/api/demo/double-release', ['attempt' => 'a'])->assertUnauthorized();

    CurrentWorkspace::set(Workspace::live()->id);
    Livewire::actingAs($this->user)->test(BreakItDrawer::class)->assertStatus(404);
});

it('the double release endpoint limits an attempt rate per workspace', function () {
    config()->set('session.driver', 'array');
    $rig = Rig::arm();
    $race = $this->heist->prepareDoubleRelease($rig);
    $status = null;

    for ($i = 0; $i < 121; $i++) {
        $status = $this->actingAs($this->user)->withSession(['wk.break_it.race' => $race])->postJson('/api/demo/double-release', ['attempt' => $i % 2 === 0 ? 'a' : 'b'])->getStatusCode();
        if ($status === 429) {
            break;
        }
    }

    expect($status)->toBe(429)->and($i)->toBe(120);
});
