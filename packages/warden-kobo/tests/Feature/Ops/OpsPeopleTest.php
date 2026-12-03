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
    $this->admin = OpsWorld::user('member', $this->live, ['resolver' => null], 'Admin');
    $this->desk = OpsWorld::user('member', $this->live, ['origin' => 'loc:a'], 'Desk');
    $this->target = OpsWorld::user('member', $this->live, [], 'Target');
});
afterEach(fn () => CurrentWorkspace::clear());

function wkOpsLog(int $user): array
{
    return DB::table('wk_party_log')->where('user_id', $user)->orderBy('id')->get()->all();
}

it('lists members with kind and masked phone, grants and payout last4 only', function () {
    DB::table('wk_payout_accounts')->insert(['workspace_id' => $this->live, 'user_id' => $this->target->id, 'bank' => 'fb1', 'last4' => '4321', 'fingerprint' => str_repeat('f', 64), 'updated_at' => now()]);
    $page = $this->actingAs($this->admin)->get('/ops/people')->assertOk()->getContent();
    expect($page)->toContain('Target')->toContain('member')->toContain('4321')->toContain('loc:a')
        ->not->toContain((string) $this->target->phone)->not->toContain(str_repeat('f', 64));
});

it('never lists another workspace\'s people', function () {
    OpsWorld::user('member', LedgerSeed::workspace(), ['resolver' => null], 'Zzstranger');
    $this->actingAs($this->admin)->get('/ops/people')->assertOk()->assertDontSee('Zzstranger');
});

it('lets an administering actor permit a resolver and logs it to wk_party_log, once', function () {
    $this->actingAs($this->admin)->post('/ops/people/access', ['user_id' => $this->target->id])->assertRedirect();
    $this->actingAs($this->admin)->post('/ops/people/access', ['user_id' => $this->target->id])->assertRedirect();
    expect(DB::table('wk_grants')->where('user_id', $this->target->id)->where('role', 'resolver')->count())->toBe(1);
    $log = wkOpsLog($this->target->id);
    expect($log)->toHaveCount(1)
        ->and($log[0]->action)->toBe('grant')->and($log[0]->role)->toBe('resolver')
        ->and((int) $log[0]->actor_user_id)->toBe($this->admin->id)->and($log[0]->draft_id)->toBeNull()
        ->and((int) $log[0]->workspace_id)->toBe($this->live);
});

it('withdraws a resolver permission and logs it', function () {
    $this->actingAs($this->admin)->post('/ops/people/access', ['user_id' => $this->target->id]);
    $id = DB::table('wk_grants')->where('user_id', $this->target->id)->value('id');
    $this->actingAs($this->admin)->post('/ops/people/access/'.$id.'/withdraw')->assertRedirect();
    expect(DB::table('wk_grants')->where('user_id', $this->target->id)->count())->toBe(0);
    $log = wkOpsLog($this->target->id);
    expect(array_column($log, 'action'))->toBe(['grant', 'revoke'])->and((int) $log[1]->actor_user_id)->toBe($this->admin->id);
    $this->actingAs($this->admin)->post('/ops/people/access/'.$id.'/withdraw')->assertRedirect();
    expect(wkOpsLog($this->target->id))->toHaveCount(2);
});

it('refuses to withdraw the actor\'s own access', function () {
    $id = DB::table('wk_grants')->where('user_id', $this->admin->id)->value('id');
    $this->actingAs($this->admin)->post('/ops/people/access/'.$id.'/withdraw')->assertRedirect()->assertSessionHas('ops_error');
    expect(DB::table('wk_grants')->where('id', $id)->exists())->toBeTrue()->and(wkOpsLog($this->admin->id))->toBe([]);
});

it('refuses a non-member target and a target in another workspace', function () {
    $owner = OpsWorld::user('owner', $this->live);
    $other = OpsWorld::user('member', LedgerSeed::workspace(), [], 'Other');
    foreach ([$owner, $other] as $bad) {
        $this->actingAs($this->admin)->post('/ops/people/access', ['user_id' => $bad->id])->assertRedirect()->assertSessionHas('ops_error');
        expect(DB::table('wk_grants')->where('user_id', $bad->id)->count())->toBe(0)->and(wkOpsLog($bad->id))->toBe([]);
    }
});

it('refuses to withdraw a grant of another workspace', function () {
    $other = OpsWorld::user('member', LedgerSeed::workspace(), ['resolver' => null], 'Other');
    $id = DB::table('wk_grants')->where('user_id', $other->id)->value('id');
    $this->actingAs($this->admin)->post('/ops/people/access/'.$id.'/withdraw')->assertRedirect()->assertSessionHas('ops_error');
    expect(DB::table('wk_grants')->where('id', $id)->exists())->toBeTrue();
});

it('gives 403 on the actions to staff without an administering grant, a plain member and a bearer token', function () {
    foreach ([$this->desk, OpsWorld::user('member', $this->live)] as $user) {
        $this->actingAs($user)->post('/ops/people/access', ['user_id' => $this->target->id])->assertForbidden();
    }
    $this->withHeader('Authorization', 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD')->post('/ops/people/access', ['user_id' => $this->target->id])->assertForbidden();
    expect(DB::table('wk_grants')->where('user_id', $this->target->id)->count())->toBe(0);
});
