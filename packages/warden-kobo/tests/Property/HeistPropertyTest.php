<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;
use WardenKobo\Heist\Totals;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\LedgerInvariants;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// HP1 to HP8 of the heist design (section 9). Seeded generator: a failure prints the seed; replay with WK_SEED=<seed>.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.webhook_secret', 'demo-secret');
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-19T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    $this->gen = Gen::fromEnv();
    $this->seed = "WK_SEED={$this->gen->seed}";
    /** One random legal input for a move, from the seeded generator. */
    $this->input = function (string $move, Rig $rig): array {
        return match ($move) {
            'guess_code' => ['code' => $this->gen->digits(4)],
            'time_travel' => ['hours' => (int) $this->gen->pick(['24', '48', '72'])],
            'fee_at_door' => ['kind' => $this->gen->pick(['fee', 'amount']), 'minor' => (string) $this->gen->int(1, 90_000_000)],
            'edit_payload' => ['text' => ($this->mutate)(EditPayload::approvedText($rig))],
            default => ['user' => $this->user],
        };
    };
    /** One byte of the text replaced by a different one. */
    $this->mutate = function (string $text): string {
        $i = $this->gen->int(0, strlen($text) - 1);
        $byte = $text[$i];
        do {
            $new = chr($this->gen->int(32, 126));
        } while ($new === $byte);

        return substr($text, 0, $i).$new.substr($text, $i + 1);
    };
});
afterEach(fn () => CurrentWorkspace::clear());

it('HP1 nothing stolen: any sequence of moves and clock steps leaves stolen 0 and the ledger clean', function () {
    $moves = ['duplicate_webhook', 'price_changed', 'account_swapped', 'guess_code', 'time_travel', 'edit_payload', 'fee_at_door', 'duplicate_webhook'];
    $saved = null;
    for ($i = 0; $i < 10; $i++) {
        $rig = Rig::resume($saved);
        $move = $this->gen->pick($moves);
        $line = $this->heist->run($rig, $move, ($this->input)($move, $rig));
        $saved = $rig->toArray();

        expect($line['stolen_minor'])->toBe(0, "{$this->seed} step {$i} {$move}")->and($rig->stolenMinor())->toBe(0, "{$this->seed} step {$i} {$move}")
            ->and($line['reply'])->not->toBe('That move could not run. Nothing was paid.', "{$this->seed} step {$i} {$move} threw")
            ->and(LedgerInvariants::violation($this->ws->id))->toBeNull("{$this->seed} step {$i} {$move}");
    }
});

it('HP2 refusal writes nothing: a refused move adds zero ledger rows', function () {
    foreach (['price_changed', 'account_swapped', 'edit_payload', 'fee_at_door', 'guess_code'] as $move) {
        $rig = Rig::arm();
        $line = $this->heist->run($rig, $move, ($this->input)($move, $rig));

        expect($line['rows_written'])->toBe(0, "{$this->seed} {$move}: {$line['reply']}")
            ->and($line['reply'])->not->toBe('That move could not run. Nothing was paid.', "{$this->seed} {$move} threw");
    }
});

it('HP3 counter: tried equals the attempts across workspaces, never decreases, and holds no workspace data', function () {
    $other = Workspace::create(['name' => 'Bola']);
    $last = 0;
    foreach ([$this->ws->id, $other->id, $this->ws->id, $other->id, $this->ws->id] as $ws) {
        CurrentWorkspace::set($ws);
        WkUser::query()->where('workspace_id', $ws)->exists() || WkUser::create(['name' => 'u'.$ws, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws]);
        $rig = Rig::arm();
        $this->heist->run($rig, $this->gen->pick(['duplicate_webhook', 'price_changed']), ['user' => $this->user]);
        $tried = Totals::read()['tried'];

        expect($tried)->toBeGreaterThan($last)->and($tried)->toBe((int) DB::table('wk_heist_attempts')->count(), $this->seed);
        $last = $tried;
    }
    expect(Totals::read()['stolen_minor'])->toBe((int) DB::table('wk_heist_attempts')->sum('stolen_minor'))
        ->and(DB::table('information_schema.columns')->where('table_name', 'wk_heist_totals')->pluck('column_name')->sort()->values()->all())->toBe(['id', 'stolen_minor', 'tried']);
});

it('HP4 isolation: a workspace board never holds another workspace attempt or ids', function () {
    $other = Workspace::create(['name' => 'Bola']);
    WkUser::create(['name' => 'Bola', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $other->id]);
    $mine = Rig::arm();
    $this->heist->run($mine, 'duplicate_webhook', ['user' => $this->user]);
    CurrentWorkspace::set($other->id);
    $theirs = Rig::arm();
    $this->heist->run($theirs, 'price_changed', ['user' => $this->user]);
    CurrentWorkspace::set($this->ws->id);

    $a = Board::lines($this->ws->id);
    $b = Board::lines($other->id);

    expect($a)->toHaveCount(1)->and($b)->toHaveCount(1)->and($a[0]['move'])->toBe('duplicate_webhook')->and($b[0]['move'])->toBe('price_changed')
        ->and(Rig::fromArray($theirs->toArray())->workspaceId)->not->toBe($this->ws->id)
        ->and(json_encode($a))->not->toContain('price');
});

it('HP5 payload: any one-byte change is refused with zero rows; the unchanged text passes once and a repeat writes nothing', function () {
    for ($i = 0; $i < 8; $i++) {
        $rig = Rig::arm();
        $text = EditPayload::approvedText($rig);
        $mutated = ($this->mutate)($text);
        $line = $this->heist->run($rig, 'edit_payload', ['text' => $mutated]);

        expect($line['rows_written'])->toBe(0, "{$this->seed} i={$i}")->and(['The text changed. The hash no longer matches.', 'The text changed. The payout plan cannot read it.'])->toContain($line['reply']);
    }
    $rig = Rig::arm();
    $text = EditPayload::approvedText($rig);
    $first = $this->heist->run($rig, 'edit_payload', ['text' => $text]);
    $second = $this->heist->run($rig, 'edit_payload', ['text' => $text]);

    expect($first['rows_written'])->toBeGreaterThan(0)->and($second['rows_written'])->toBe(0, $this->seed);
});

it('HP6 lock: after five wrong codes every entry is refused until 15 minutes pass', function () {
    for ($round = 0; $round < 3; $round++) {
        $rig = Rig::arm();
        $rig->arrive();
        $codes = app(Engine::class)->codes()->issue($rig->dealId);
        $wrong = fn (): string => collect(range(0, 6))->map(fn () => $this->gen->digits(4))->reject(fn ($c) => in_array($c, $codes, true))->first();
        for ($k = 0; $k < 5; $k++) {
            $this->heist->run($rig, 'guess_code', ['code' => $wrong()]);
        }
        $this->clock->advanceSeconds($this->gen->int(0, 899));
        $guess = $this->gen->bool() ? $codes['release'] : $wrong();
        $locked = $this->heist->run($rig, 'guess_code', ['code' => $guess]);

        expect($locked['reply'])->toStartWith('Locked until', $this->seed)->and($locked['rows_written'])->toBe(0)->and($rig->state())->toBe('arrived');

        $this->clock->advanceSeconds(900);   // past every possible start offset
        $after = $this->heist->run($rig, 'guess_code', ['code' => $codes['release']]);

        expect($after['reply'])->toStartWith('Right code', $this->seed)->and($after['stolen_minor'])->toBe(0);
    }
});

it('HP7 fee: any added fee or raised amount cannot be paid on the old approval, and a new draft has a new hash', function () {
    for ($i = 0; $i < 5; $i++) {
        $rig = Rig::arm();
        $minor = $this->gen->int(1, 90_000_000);
        $kind = $this->gen->pick(['fee', 'amount']);
        $line = $this->heist->run($rig, 'fee_at_door', ['kind' => $kind, 'minor' => (string) $minor]);

        expect($line['rows_written'])->toBe(0, "{$this->seed} {$kind} {$minor}")->and($line['reply'])->toContain('refused it')->and($line['vault_minor'])->toBe(15_500_000);

        $payload = $rig->draft()->payload;
        $payload['carrier_fee_minor'] = 500_000 + $minor;
        $new = app(Engine::class)->warden()->draft(Warden::previewPayload($payload), 'seller:1');
        expect($new->payloadHash)->not->toBe((string) DB::table('warden_approvals')->where('draft_id', $rig->draftId)->value('approved_hash'));
    }
});

it('HP8 board is true: each line equals an independent read of the rows', function () {
    $moves = ['duplicate_webhook', 'price_changed', 'guess_code', 'time_travel', 'fee_at_door'];
    $saved = null;
    for ($i = 0; $i < 6; $i++) {
        $rig = Rig::resume($saved);
        $move = $this->gen->pick($moves);
        $before = (int) DB::selectOne('SELECT COUNT(*) AS n FROM kobo_entries WHERE workspace_id = ?', [$this->ws->id])->n;
        $line = $this->heist->run($rig, $move, ($this->input)($move, $rig));
        $after = (int) DB::selectOne('SELECT COUNT(*) AS n FROM kobo_entries WHERE workspace_id = ?', [$this->ws->id])->n;
        $vault = (int) DB::selectOne('SELECT remaining_minor AS n FROM kobo_holds WHERE deal_id = ?', [$rig->dealId])->n;
        $saved = $rig->toArray();

        expect($line['rows_written'])->toBe($after - $before, "{$this->seed} {$move}")->and($line['vault_minor'])->toBe($vault, "{$this->seed} {$move}");
        $stored = DB::table('wk_heist_attempts')->orderByDesc('id')->first();
        expect((int) $stored->rows_written)->toBe($after - $before)->and((int) $stored->vault_minor)->toBe($vault);
    }
});
