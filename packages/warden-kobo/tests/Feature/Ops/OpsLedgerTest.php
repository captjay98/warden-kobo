<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    $this->clock = OpsWorld::boot();
    $this->live = Workspace::live()->id;
    $this->staff = OpsWorld::user('member', $this->live, ['resolver' => null]);
});
afterEach(fn () => CurrentWorkspace::clear());

it('shows the tape, the accounts and the active holds of the workspace only', function () {
    $mine = OpsWorld::deal($this->live);
    OpsWorld::deal(LedgerSeed::workspace());
    $page = $this->actingAs($this->staff)->get('/ops/ledger')->assertOk()->getContent();
    expect($page)->toContain('hold:'.$mine['id'])->toContain('₦155,000')->not->toContain('hold:'.($mine['id'] + 1));
    expect($page)->toContain('Active holds');
});

it('filters the tape by deal ref, account kind, direction, operation and date range', function () {
    $a = OpsWorld::deal($this->live);
    $b = OpsWorld::deal($this->live);
    $page = $this->actingAs($this->staff)->get('/ops/ledger?deal='.$a['ref'])->assertOk()->getContent();
    expect($page)->toContain('hold:'.$a['id'])->not->toContain('hold:'.$b['id']);

    $op = DB::table('kobo_postings')->where('workspace_id', $this->live)->value('operation');
    $this->actingAs($this->staff)->get('/ops/ledger?operation=no-such-operation')->assertOk()->assertSee('No ledger entries match.');
    $this->actingAs($this->staff)->get('/ops/ledger?operation='.$op)->assertOk()->assertDontSee('No ledger entries match.');
    $this->actingAs($this->staff)->get('/ops/ledger?kind=hold&direction=credit')->assertOk()->assertSee('hold:');
    $this->actingAs($this->staff)->get('/ops/ledger?kind=platform_fee&direction=debit')->assertOk()->assertSee('No ledger entries match.');
    $this->actingAs($this->staff)->get('/ops/ledger?from=2099-01-01')->assertOk()->assertSee('No ledger entries match.');
    $this->actingAs($this->staff)->get('/ops/ledger?from=2000-01-01&to=2099-01-01')->assertOk()->assertDontSee('No ledger entries match.');
});

it('exports the tape as CSV, one row per entry, integer kobo and naira text, workspace only', function () {
    $mine = OpsWorld::deal($this->live);
    OpsWorld::deal(LedgerSeed::workspace());
    $res = $this->actingAs($this->staff)->get('/ops/ledger/export.csv')->assertOk();
    expect($res->headers->get('content-type'))->toContain('text/csv');
    $lines = array_values(array_filter(explode("\n", trim($res->streamedContent()))));
    expect($lines[0])->toBe('at,posting,operation,account,direction,amount_minor,amount_naira');
    $entries = DB::table('kobo_entries')->where('workspace_id', $this->live)->count();
    expect(count($lines) - 1)->toBe($entries);
    expect($lines[1])->toMatch('/,(debit|credit),\d+,/')->not->toContain('.5');
    expect(implode("\n", $lines))->toContain('15500000,155000.00')->not->toContain('float');
    expect($mine['id'])->toBeInt();
});

it('guards CSV cells that start with a formula character', function () {
    $deal = OpsWorld::deal($this->live);
    $accounts = DB::table('kobo_accounts')->where('workspace_id', $this->live)->orderBy('id')->limit(2)->pluck('id');
    DB::transaction(function () use ($accounts) {
        $posting = DB::table('kobo_postings')->insertGetId(['workspace_id' => $this->live, 'idempotency_key' => 'csv-guard', 'operation' => '=HYPERLINK("x")', 'result' => '{}', 'created_at' => now()]);
        DB::table('kobo_entries')->insert([
            ['workspace_id' => $this->live, 'posting_id' => $posting, 'account_id' => $accounts[0], 'direction' => 'debit', 'amount_minor' => 100, 'created_at' => now()],
            ['workspace_id' => $this->live, 'posting_id' => $posting, 'account_id' => $accounts[1], 'direction' => 'credit', 'amount_minor' => 100, 'created_at' => now()],
        ]);
    });
    $csv = $this->actingAs($this->staff)->get('/ops/ledger/export.csv')->assertOk()->streamedContent();
    expect($csv)->toContain(",\"'=HYPERLINK")->not->toContain(',"=HYPERLINK')->not->toContain(',=HYPERLINK');
});

it('refuses the export to a plain member and to a bearer token', function () {
    $this->actingAs(OpsWorld::user('member', $this->live))->get('/ops/ledger/export.csv')->assertForbidden();
    $this->withHeader('Authorization', 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD')->get('/ops/ledger/export.csv')->assertForbidden();
});

it('shows a drifted ledger as DRIFT on the integrity card (LedgerVerifier health check)', function () {
    $deal = OpsWorld::deal($this->live);
    $page = $this->actingAs($this->staff)->get('/ops')->assertOk()->getContent();
    expect($page)->toContain('BALANCED');
    DB::table('kobo_holds')->where('deal_id', $deal['id'])->update(['remaining_minor' => 1]);
    $this->actingAs($this->staff)->get('/ops')->assertOk()->assertSee('DRIFT')->assertSee($deal['ref']);
});
