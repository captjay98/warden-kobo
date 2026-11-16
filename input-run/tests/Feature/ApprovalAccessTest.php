<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Workspace\CurrentWorkspace;

// 11.6 (R20.25, R20.1): the approval link needs the farmer's own signed-in session, then returns to F2.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('sends a visitor who is not signed in to sign in, then back to the approval page', function () {
    $judge = Judge::make('Ada');
    Judge::enter($judge);
    $draft = Orders::draft();
    CurrentWorkspace::clear();

    $this->get('/o/'.$draft->token)->assertRedirect(route('warden-kobo.judge.login'));

    $this->post(route('warden-kobo.judge.login.store'), ['name' => 'Ada', 'password' => 'password-one'])->assertRedirect(url('/o/'.$draft->token));
    $this->get('/o/'.$draft->token)->assertOk()->assertSee('Approve this exact order');
    expect(DB::table('escrow_deals')->count())->toBe(0);
});

it('another judge cannot open or approve it', function () {
    $a = Judge::make('Ada');
    $b = Judge::make('Bola');
    Judge::enter($a);
    $draft = Orders::draft();
    CurrentWorkspace::clear();

    $this->actingAs($b)->get('/o/'.$draft->token)->assertNotFound();
    expect(DB::table('escrow_deals')->count())->toBe(0);
});

it('the approve action is a Livewire POST that needs the CSRF token (the page carries it)', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = Orders::draft();

    $this->actingAs($judge)->get('/o/'.$draft->token)->assertOk()->assertSee('csrf-token', false);
});

it('a cancelled or replaced order shows no approve button, only why', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = Orders::draft();
    app(WardenKobo\Workspace\Engine::class)->warden()->cancelDraft($draft, 'agent', 'c1');

    $this->actingAs($judge)->get('/o/'.$draft->token)->assertOk()->assertSee('cancelled or replaced')->assertDontSee('Approve this exact order');
});
