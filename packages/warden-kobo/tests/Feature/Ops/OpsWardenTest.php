<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    $this->clock = OpsWorld::boot();
    $this->live = Workspace::live()->id;
    $this->staff = OpsWorld::user('member', $this->live, ['resolver' => null]);
});
afterEach(fn () => CurrentWorkspace::clear());

function wkOpsOpenDraft(int $workspace): string
{
    $w = new Warden($workspace, app(\WardenKobo\Workspace\Engine::BASE_CLOCK));
    $d = $w->draft(['total_minor' => 1_000_000, 'item' => ['amount_minor' => 1_000_000], 'carrier_fee_minor' => 0, 'platform_fee_minor' => 0], 'p');

    return (string) $d->ref;
}

it('derives open, approved, cancelled and expired from the rows and shows the hashes', function () {
    $approved = OpsWorld::deal($this->live)['ref'];
    $open = wkOpsOpenDraft($this->live);
    $cancelled = wkOpsOpenDraft($this->live);
    $expired = wkOpsOpenDraft($this->live);
    DB::table('warden_drafts')->where('ref', $cancelled)->update(['cancelled_at' => $this->clock->now()->toIso8601String()]);
    DB::table('warden_drafts')->where('ref', $expired)->update(['expires_at' => $this->clock->now()->subHour()->toIso8601String()]);

    $page = $this->actingAs($this->staff)->get('/ops/warden')->assertOk()->getContent();
    foreach ([$approved => 'approved', $open => 'open', $cancelled => 'cancelled', $expired => 'expired'] as $ref => $status) {
        expect($page)->toMatch('/'.$ref.'.{0,400}?'.strtoupper($status).'/s');
    }
    $hash = DB::table('warden_drafts')->where('ref', $approved)->value('payload_hash');
    expect($page)->toContain((string) $hash)->toContain('MATCH');
});

it('flags an approval whose hash differs from the draft as MISMATCH', function () {
    $ref = wkOpsOpenDraft($this->live);
    $draftId = DB::table('warden_drafts')->where('ref', $ref)->value('id');
    DB::table('warden_approvals')->insert(['workspace_id' => $this->live, 'draft_id' => $draftId, 'approved_hash' => str_repeat('a', 64), 'approver_ref' => 'a', 'approved_at' => now()]);
    $this->actingAs($this->staff)->get('/ops/warden')->assertOk()->assertSee('MISMATCH');
});

it('never shows another workspace\'s drafts', function () {
    $other = OpsWorld::deal(LedgerSeed::workspace())['ref'];
    $this->actingAs($this->staff)->get('/ops/warden')->assertOk()->assertDontSee($other);
});

it('lists MCP calls redacted and heist attempts', function () {
    DB::table('mcp_calls')->insert([
        'workspace_id' => $this->live, 'origin' => 'mcp', 'server' => 'srv', 'kind' => 'tool', 'name' => 'draft_deal',
        'arguments' => json_encode(['note' => 'open https://x.test/d/SECRETTOKENVALUE1234567890ABCDEFGHIJKLMN now', 'authorization' => 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD']),
        'result' => json_encode(['ok' => true]), 'outcome' => 'ok', 'duration_ms' => 5, 'created_at' => now(),
    ]);
    DB::table('wk_heist_attempts')->insert([
        'workspace_id' => $this->live, 'move' => 'double_spend', 'reply' => 'Refused by the gate.', 'rows_written' => 0,
        'vault_minor' => 5_000_000, 'naive_took_minor' => 0, 'naive_minor' => 0, 'stolen_minor' => 0, 'created_at' => now(),
    ]);
    $page = $this->actingAs($this->staff)->get('/ops/warden')->assertOk()->getContent();
    expect($page)->toContain('draft_deal')->toContain('double_spend')->toContain('₦50,000')
        ->not->toContain('SECRETTOKENVALUE1234567890ABCDEFGHIJKLMN')->not->toContain('abcdefghijklmnopqrstuvwxyz0123456789ABCD');
});

it('degrades when the telemetry table is missing', function () {
    \Illuminate\Support\Facades\Schema::dropIfExists('wk_heist_attempts');
    $this->actingAs($this->staff)->get('/ops/warden')->assertOk()->assertSee('Not available in this app: wk_heist_attempts does not exist');
});
