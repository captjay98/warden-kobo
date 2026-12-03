<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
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

it('shows held money and counts from the workspace deals', function () {
    OpsWorld::deal($this->live);
    $html = $this->actingAs($this->staff)->get('/ops')->assertOk()->getContent();
    expect($html)->toContain('Held')->toContain('155,000')->toContain('Active');
});

it('shows BALANCED, then DRIFT after a corrupted hold, and Re-verify re-runs it', function () {
    $deal = OpsWorld::deal($this->live);
    $this->actingAs($this->staff)->get('/ops')->assertSee('BALANCED')->assertDontSee('DRIFT');

    DB::unprepared('ALTER TABLE kobo_holds DISABLE TRIGGER USER');
    DB::table('kobo_holds')->where('deal_id', $deal['id'])->update(['remaining_minor' => 1]);
    DB::unprepared('ALTER TABLE kobo_holds ENABLE TRIGGER USER');

    $this->actingAs($this->staff)->get('/ops')->assertSee('DRIFT')->assertSee($deal['ref']);
    $this->actingAs($this->staff)->post('/ops/verify')->assertRedirect(route('warden-kobo.ops.overview'));
});

it('lists a disputed deal in the attention queue', function () {
    $deal = OpsWorld::deal($this->live);
    DB::table('escrow_deals')->where('id', $deal['id'])->update(['state' => 'disputed_pending_resolution']);
    $this->actingAs($this->staff)->get('/ops')->assertSee('Attention')->assertSee($deal['ref']);
});

it('lists an unmatched webhook in the attention queue', function () {
    DB::table('webhook_events')->insert(['workspace_id' => $this->live, 'event_id' => 'evt_unmatched_1', 'type' => 'charge', 'unmatched' => true, 'received_at' => now()]);
    $this->actingAs($this->staff)->get('/ops')->assertSee('evt_unmatched_1');
});
