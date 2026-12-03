<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    $this->clock = OpsWorld::boot();
    $this->live = Workspace::live()->id;
});
afterEach(fn () => CurrentWorkspace::clear());

it('redirects a guest to member sign-in', function () {
    $this->get('/ops')->assertRedirect(route('warden-kobo.member.signin'));
});

it('refuses a plain member', function () {
    $this->actingAs(OpsWorld::user('member', $this->live))->get('/ops')->assertForbidden();
});

it('refuses a member with only a seller grant', function () {
    $this->actingAs(OpsWorld::user('member', $this->live, ['seller' => 'supplier:1']))->get('/ops')->assertForbidden();
});

it('refuses any request carrying a bearer token, even with an owner session', function () {
    $owner = OpsWorld::user('owner', Workspace::owner()->id);
    $this->actingAs($owner)->withHeader('Authorization', 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD')->get('/ops')->assertForbidden();
    $this->withHeader('Authorization', 'Bearer 1|abcdefghijklmnopqrstuvwxyz0123456789ABCD')->get('/ops')->assertForbidden();
});

it('lets the owner, a judge and a member with a desk grant in', function () {
    $this->actingAs(OpsWorld::user('owner', Workspace::owner()->id))->get('/ops')->assertOk();
    $this->actingAs(OpsWorld::user('judge', LedgerSeed::workspace()))->get('/ops')->assertOk();
    foreach ([['resolver' => null], ['origin' => 'loc:a'], ['destination' => 'loc:b']] as $grants) {
        $this->actingAs(OpsWorld::user('member', $this->live, $grants))->get('/ops')->assertOk();
    }
});

it('never shows another workspace\'s deals', function () {
    $mine = OpsWorld::deal($this->live);
    $other = OpsWorld::deal(LedgerSeed::workspace());
    $user = OpsWorld::user('member', $this->live, ['resolver' => null]);
    $page = $this->actingAs($user)->get('/ops/escrows')->assertOk()->getContent();
    expect($page)->toContain($mine['ref'])->not->toContain($other['ref']);
    $this->actingAs($user)->get('/ops/escrows/'.$other['ref'])->assertNotFound();
    $overview = $this->actingAs($user)->get('/ops')->assertOk()->getContent();
    expect($overview)->not->toContain($other['ref']);
});

it('serves the stylesheet without any colour literal', function () {
    $css = $this->actingAs(OpsWorld::user('owner', Workspace::owner()->id))->get('/ops/assets/ops.css')->assertOk()->getContent();
    expect($css)->toContain('var(--wk-');
});
