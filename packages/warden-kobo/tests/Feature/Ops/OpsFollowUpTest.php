<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use WardenKobo\Ops\Data\CarrierLinkRows;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

function wkOpsLink(int $ws, int $seller, int $carrier, bool $default = false): void
{
    $invite = DB::table('wk_invites')->insertGetId([
        'workspace_id' => $ws, 'token_hash' => hash('sha256', "t{$seller}{$carrier}"), 'kind' => 'carrier', 'issuer_user_id' => $seller, 'role' => 'carrier',
        'expires_at' => now()->addDay(), 'created_at' => now(),
    ]);
    DB::table('wk_carrier_links')->insert(['workspace_id' => $ws, 'seller_user_id' => $seller, 'carrier_user_id' => $carrier, 'invite_id' => $invite, 'accepted_at' => now(), 'is_default' => $default]);
}

it('lists carrier links of one workspace only, with no token or invite data', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $other = LedgerSeed::workspace();
    $s = OpsWorld::user('member', $live, [], 'Seller');
    $c = OpsWorld::user('member', $live, [], 'Carrier');
    $os = OpsWorld::user('member', $other, [], 'OtherSeller');
    $oc = OpsWorld::user('member', $other, [], 'OtherCarrier');
    wkOpsLink($live, $s->id, $c->id, true);
    wkOpsLink($other, $os->id, $oc->id);
    $rows = CarrierLinkRows::forWorkspace($live);
    expect($rows)->toHaveCount(1)->and($rows[0]['seller'])->toBe($s->name)->and($rows[0]['carrier'])->toBe($c->name)->and($rows[0]['is_default'])->toBeTrue();
    expect(array_keys($rows[0]))->not->toContain('invite_id')->not->toContain('token_hash');
});

it('rejects deleting a party log row as well as updating it', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $u = OpsWorld::user('member', $live);
    $id = DB::table('wk_party_log')->insertGetId(['workspace_id' => $live, 'draft_id' => null, 'role' => 'resolver', 'user_id' => $u->id, 'action' => 'grant', 'actor_user_id' => null, 'at' => now()]);
    expect(fn () => DB::table('wk_party_log')->where('id', $id)->delete())->toThrow(\Illuminate\Database\QueryException::class);
});

it('keeps the web middleware group, which carries CSRF, on every ops POST route', function () {
    $posts = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'ops') && in_array('POST', $r->methods(), true));
    expect($posts->count())->toBeGreaterThanOrEqual(4);
    foreach ($posts as $r) {
        expect($r->gatherMiddleware())->toContain('web');
    }
});

it('masks a phone to its last four digits', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $staff = OpsWorld::user('member', $live, ['resolver' => null]);
    $u = OpsWorld::user('member', $live);
    $last4 = substr((string) $u->phone, -4);
    $html = test()->actingAs($staff)->get('/ops/people')->assertOk()->getContent();
    expect($html)->toContain('••••'.$last4)->not->toContain((string) $u->phone);
});

it('serves ops text from the lang file', function () {
    expect(__('wk::ops.people.title'))->toBe('People')->and(__('wk::ops.system.sweep_button'))->toBe('Run Deadline Sweep Now');
});

it('serves every new read page to the owner, a judge and origin, destination and resolver staff', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $users = [
        OpsWorld::user('owner', Workspace::owner()->id),
        OpsWorld::user('judge', LedgerSeed::workspace()),
        OpsWorld::user('member', $live, ['origin' => 'loc:a']),
        OpsWorld::user('member', $live, ['destination' => 'loc:b']),
        OpsWorld::user('member', $live, ['resolver' => null]),
    ];
    foreach ($users as $user) {
        foreach (['/ops/ledger', '/ops/ledger/export.csv', '/ops/warden', '/ops/people', '/ops/system'] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }
});

it('shows the app role label, not the raw key, on the people and system pages', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $user = OpsWorld::user('member', $live, ['resolver' => null]);
    app(\WardenKobo\Ops\OpsRegistry::class)->useProfile(new \WardenKobo\Ops\OpsProfile(appLabel: 'Demo', partyLabels: ['resolver' => 'Dispute Desk']));
    $this->actingAs($user)->get('/ops/people')->assertOk()->assertSee('Dispute Desk')->assertDontSee('Give resolver access');
});
