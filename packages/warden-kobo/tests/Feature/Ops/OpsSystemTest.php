<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

function wkOpsWebhook(int $ws, string $id, bool $unmatched, array $result = ['ok' => true]): int
{
    return (int) DB::table('webhook_events')->insertGetId(['workspace_id' => $ws, 'event_id' => $id, 'type' => 'charge.success', 'result' => json_encode($result), 'unmatched' => $unmatched, 'received_at' => now()]);
}

it('lists webhook events, filters unmatched and shows a redacted payload', function () {
    wkOpsWebhook($this->live, 'evt_ok_1', false);
    $bad = wkOpsWebhook($this->live, 'evt_bad_1', true, ['note' => 'link https://x.test/d/SECRETTOKENVALUE1234567890ABCDEFGHIJKLMN', 'auth' => 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD']);
    wkOpsWebhook(LedgerSeed::workspace(), 'evt_other_1', true);
    $all = $this->actingAs($this->staff)->get('/ops/system')->assertOk()->getContent();
    expect($all)->toContain('evt_ok_1')->toContain('evt_bad_1')->not->toContain('evt_other_1');
    $only = $this->actingAs($this->staff)->get('/ops/system?unmatched=1')->assertOk()->getContent();
    expect($only)->toContain('evt_bad_1')->not->toContain('evt_ok_1');
    $view = $this->actingAs($this->staff)->get('/ops/system?event='.$bad)->assertOk()->getContent();
    expect($view)->toContain('Payload')->not->toContain('SECRETTOKENVALUE1234567890ABCDEFGHIJKLMN')->not->toContain('abcdefghijklmnopqrstuvwxyz0123456789ABCD');
});

it('does not open another workspace\'s webhook payload', function () {
    $other = wkOpsWebhook(LedgerSeed::workspace(), 'evt_other_2', true, ['marker' => 'OTHERMARK']);
    $this->actingAs($this->staff)->get('/ops/system?event='.$other)->assertOk()->assertDontSee('OTHERMARK');
});

it('hides otp and invite SMS bodies and shows notices', function () {
    $ins = fn (string $kind, string $body, int $ws) => DB::table('sms_messages')->insert(['workspace_id' => $ws, 'to_role' => 'buyer', 'kind' => $kind, 'body' => $body, 'queued_at' => now()]);
    $ins('otp', 'Your code is 482913', $this->live);
    $ins('invite', 'Join: https://x.test/i/INVITETOKEN999', $this->live);
    $ins('notice', 'Payment held for your order', $this->live);
    $ins('notice', 'OTHERWORKSPACEBODY', LedgerSeed::workspace());
    $page = $this->actingAs($this->staff)->get('/ops/system')->assertOk()->getContent();
    expect($page)->toContain('Payment held for your order')->toContain('[hidden]')
        ->not->toContain('482913')->not->toContain('INVITETOKEN999')->not->toContain('OTHERWORKSPACEBODY');
});

it('runs the deadline sweep for the session workspace only', function () {
    $mine = OpsWorld::deal($this->live);
    $theirs = OpsWorld::deal(LedgerSeed::workspace());
    $past = $this->clock->now()->subHour()->toIso8601String();
    DB::table('escrow_deals')->whereIn('id', [$mine['id'], $theirs['id']])->update(['deadline_at' => $past, 'deadline_kind' => 'dispatch']);
    $before = DB::table('escrow_deals')->where('id', $mine['id'])->value('state');
    $this->actingAs($this->staff)->post('/ops/system/sweep')->assertRedirect()->assertSessionHas('ops_notice');
    expect(DB::table('escrow_deals')->where('id', $mine['id'])->value('state'))->not->toBe($before)
        ->and(DB::table('escrow_deals')->where('id', $theirs['id'])->value('state'))->toBe($before);
});

it('refuses the sweep to staff without an administering grant, a plain member and a bearer token', function () {
    $desk = OpsWorld::user('member', $this->live, ['destination' => 'loc:b']);
    $this->actingAs($desk)->post('/ops/system/sweep')->assertForbidden();
    $this->actingAs(OpsWorld::user('member', $this->live))->post('/ops/system/sweep')->assertForbidden();
    $this->withHeader('Authorization', 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD')->post('/ops/system/sweep')->assertForbidden();
});

it('lets a judge sweep their own sandbox', function () {
    $this->actingAs(OpsWorld::user('judge', LedgerSeed::workspace()))->post('/ops/system/sweep')->assertRedirect();
});

it('degrades when webhook_events is missing', function () {
    Schema::dropIfExists('webhook_events');
    $this->actingAs($this->staff)->get('/ops/system')->assertOk()->assertSee('Not available in this app: webhook_events does not exist');
});
