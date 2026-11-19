<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Rig;
use WardenKobo\Heist\Totals;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// HEIST-R1.4, R1.5, R2.1, R4.1 to R4.4, design 2, 4, 5: the vault, the naive wallet, the stolen measure and the board.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
});
afterEach(fn () => CurrentWorkspace::clear());

it('arm funds one vault and one naive wallet of the same kobo', function () {
    $rig = Rig::arm();

    expect($rig->amountMinor)->toBe(15_500_000)
        ->and($rig->state())->toBe('funded')
        ->and($rig->vaultMinor())->toBe(15_500_000)
        ->and($rig->stolenMinor())->toBe(0);
    $wallets = DB::table('naive_wallets')->where('workspace_id', $this->ws->id)->get();
    expect($wallets)->toHaveCount(1)->and((int) $wallets[0]->balance_minor)->toBe(15_500_000)->and((int) $wallets[0]->id)->toBe($rig->naiveWallet);
    expect(DB::table('escrow_deals')->where('workspace_id', $this->ws->id)->count())->toBe(1);
});

it('a parked vault is re-armed', function () {
    $rig = Rig::arm();
    DB::table('escrow_deals')->where('id', $rig->dealId)->update(['state' => 'disputed_pending_resolution']);

    $next = Rig::resume($rig->toArray());

    expect($next->dealId)->not->toBe($rig->dealId)->and($next->replacedParked)->toBeTrue()->and($next->state())->toBe('funded');
    $same = Rig::resume($next->toArray());
    expect($same->dealId)->toBe($next->dealId)->and($same->replacedParked)->toBeFalse();
    expect(Rig::resume(null)->replacedParked)->toBeFalse();
});

it('a line records rows and balance read from the tables', function () {
    $rig = Rig::arm();
    $before = $rig->entries();

    $line = Board::record($rig, 'duplicate_webhook', 'Same payment notice twice. Refused.', $before, 31_000_000, 0);

    expect($line['rows_written'])->toBe(0)->and($line['vault_minor'])->toBe(15_500_000)->and($line['naive_took_minor'])->toBe(31_000_000)->and($line['reply'])->toBe('Same payment notice twice. Refused.');
    $row = DB::table('wk_heist_attempts')->first();
    expect((int) $row->rows_written)->toBe(0)->and((int) $row->vault_minor)->toBe((int) DB::table('kobo_holds')->where('deal_id', $rig->dealId)->value('remaining_minor'))
        ->and($row->move)->toBe('duplicate_webhook')->and((int) $row->stolen_minor)->toBe(0);
    expect(Totals::read())->toBe(['tried' => 1, 'stolen_minor' => 0]);
    // a posting after the baseline is counted from the rows
    $rig->escrow()->apply($rig->dealId, EscrowEvent::Dispatch, 'seller', 'rig-dispatch');
    expect(Board::record($rig, 'time_travel', 'x', $before, 0, 0)['rows_written'])->toBe($rig->entries() - $before);
});

it('stolen counts credits to accounts outside the approved payees', function () {
    $rig = Rig::arm();
    $acct = DB::table('kobo_accounts')->insertGetId(['workspace_id' => $this->ws->id, 'kind' => 'party', 'ref' => 'attacker:9']);
    $hold = (int) DB::table('kobo_accounts')->where('workspace_id', $this->ws->id)->where('kind', 'hold')->value('id');
    $posting = DB::table('kobo_postings')->insertGetId(['workspace_id' => $this->ws->id, 'idempotency_key' => 'steal', 'operation' => 'x', 'result' => '{}']);
    DB::transaction(fn () => DB::table('kobo_entries')->insert([
        ['workspace_id' => $this->ws->id, 'posting_id' => $posting, 'account_id' => $hold, 'direction' => 'debit', 'amount_minor' => 700],
        ['workspace_id' => $this->ws->id, 'posting_id' => $posting, 'account_id' => $acct, 'direction' => 'credit', 'amount_minor' => 700],
    ]));

    expect($rig->stolenMinor())->toBe(700);
});

it('the board shows only this workspace', function () {
    $rig = Rig::arm();
    Board::record($rig, 'duplicate_webhook', 'mine', $rig->entries(), 1, 0);
    $other = Workspace::create(['name' => 'Bola']);
    DB::table('wk_heist_attempts')->insert(['workspace_id' => $other->id, 'move' => 'double_release', 'reply' => 'theirs', 'rows_written' => 0, 'vault_minor' => 1, 'naive_took_minor' => 1, 'naive_minor' => 1, 'stolen_minor' => 0]);

    $lines = Board::lines($this->ws->id);

    expect($lines)->toHaveCount(1)->and($lines[0]['reply'])->toBe('mine')->and(json_encode($lines))->not->toContain('theirs');
    expect(Board::stolenTotal($this->ws->id))->toBe(0);
});

it('the adapter names the new draft url and the fee line', function () {
    $adapter = app(BreakItAdapter::class);

    expect($adapter->newDraftUrl())->toBeString()->not->toBe('')
        ->and($adapter->feeLine())->toHaveKeys(['field', 'label']);
});
