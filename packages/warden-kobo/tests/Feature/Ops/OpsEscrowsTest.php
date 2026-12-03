<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Ops\OpsProfile;
use WardenKobo\Ops\OpsRegistry;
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

it('searches by ref and filters by state', function () {
    $a = OpsWorld::deal($this->live);
    $b = OpsWorld::deal($this->live);
    DB::table('escrow_deals')->where('id', $b['id'])->update(['state' => 'disputed_pending_resolution']);

    $by = $this->actingAs($this->staff)->get('/ops/escrows?q='.$a['ref'])->assertOk()->getContent();
    expect($by)->toContain($a['ref'])->not->toContain($b['ref']);

    $st = $this->actingAs($this->staff)->get('/ops/escrows?state=disputed_pending_resolution')->assertOk()->getContent();
    expect($st)->toContain($b['ref'])->not->toContain($a['ref']);

    $this->actingAs($this->staff)->get('/ops/escrows?state=nonsense')->assertOk();
});

it('shows the detail: timeline, parties with payout last4, proofs and ledger rows', function () {
    $deal = OpsWorld::deal($this->live);
    $payer = OpsWorld::user('member', $this->live, [], 'Payer');
    $draftId = DB::table('escrow_deals')->where('id', $deal['id'])->value('draft_id');
    DB::table('deal_parties')->insert(['workspace_id' => $this->live, 'draft_id' => $draftId, 'role' => 'seller', 'user_id' => $payer->id, 'created_at' => now()]);
    DB::table('wk_payout_accounts')->insert(['workspace_id' => $this->live, 'user_id' => $payer->id, 'bank' => '058', 'last4' => '4321', 'fingerprint' => str_repeat('f', 64), 'updated_at' => now()]);
    DB::table('escrow_proofs')->insert(['workspace_id' => $this->live, 'deal_id' => $deal['id'], 'kind' => 'photo', 'meta' => json_encode(['note' => 'ok', 'token' => 'SECRET-TOKEN-VALUE'])]);

    $html = $this->actingAs($this->staff)->get('/ops/escrows/'.$deal['ref'])->assertOk()->getContent();
    expect($html)->toContain($deal['ref'])->toContain('Timeline')->toContain('Payer')->toContain('4321')
        ->toContain('photo')->toContain('hold')->toContain('Ledger')->toContain('155,000')
        ->not->toContain('SECRET-TOKEN-VALUE')->not->toContain(str_repeat('f', 64));
});

it('links to the native resolve page when the profile provides one', function () {
    $deal = OpsWorld::deal($this->live);
    app(OpsRegistry::class)->useProfile(new OpsProfile(appLabel: 'Test app', resolveUrl: fn (string $ref): ?string => '/native/resolve/'.$ref));
    $this->actingAs($this->staff)->get('/ops/escrows/'.$deal['ref'])->assertSee('/native/resolve/'.$deal['ref'], false);
});

it('never prints a code hash', function () {
    $deal = OpsWorld::deal($this->live);
    DB::table('escrow_codes')->insert(['workspace_id' => $this->live, 'deal_id' => $deal['id'], 'kind' => 'release', 'code_hash' => 'HASHVALUE123', 'salt' => 'SALTVALUE456']);
    $html = $this->actingAs($this->staff)->get('/ops/escrows/'.$deal['ref'])->assertOk()->getContent();
    expect($html)->not->toContain('HASHVALUE123')->not->toContain('SALTVALUE456');
});
