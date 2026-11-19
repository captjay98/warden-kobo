<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Workspace\CurrentWorkspace;

// 13.2 to 13.5 (R16.6): Break It in WaybillSafe, on its own payload and its own payout accounts.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

it('all scenarios give the reference amounts and refuse the right check', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $b = app(BreakIt::class);

    $dup = $b->duplicateWebhook();
    $price = $b->priceChanged();
    $swap = $b->accountSwapped();

    expect($dup['naive']['buyer_wallet_minor'])->toBe(31_000_000)->and($dup['warden']['webhook_rows'])->toBe(1)->and($dup['warden']['ledger_entries_after'])->toBe($dup['warden']['ledger_entries_before'])
        ->and($price['warden']['refused_by'])->toBe('payload')->and($swap['warden']['refused_by'])->toBe('payout_account')
        ->and($swap['naive']['paid_wallet_minor'])->toBe(15_500_000);
});

it('the double-release endpoint is a CSRF-protected JSON POST scoped to the judge, with one release and one refusal', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $rig = app(BreakIt::class)->prepareRace();
    $session = ['wk.break_it.race' => $rig];

    $a = $this->actingAs($judge)->withSession($session)->postJson('/api/demo/double-release', ['attempt' => 'a'])->assertOk()->json();
    $b = $this->actingAs($judge)->withSession($session)->postJson('/api/demo/double-release', ['attempt' => 'b'])->assertOk()->json();
    $this->flushSession();
    $this->actingAs($judge)->postJson('/api/demo/double-release', ['attempt' => 'a'])->assertStatus(422);
    auth()->logout();
    CurrentWorkspace::clear();
    $this->postJson('/api/demo/double-release', ['attempt' => 'a'])->assertUnauthorized();

    expect([$a['warden'], $b['warden']])->toContain('released')->and(DB::table('escrow_deals')->where('id', $rig['deal'])->value('state'))->toBe('completed_released');
});

it('the console offers the Break It drawer', function () {
    $this->actingAs(Judge::make())->get('/console')->assertOk()->assertSee('Break It')->assertSee('Account swapped');
});

it('Break It result lines read in naira with the exact kobo beside them', function () {
    $judge = Judge::make();

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\BreakItDrawer::class)->call('duplicateWebhook')
        ->assertSee(['₦310,000', '31,000,000 kobo', 'it should be ₦155,000 (15,500,000 kobo)', '₦155,000', '15,500,000 kobo']);
});

it('every Break It result is two columns, one big balance each, a plain reason and the ledger rows', function () {
    $judge = Tests\Support\Judge::make();
    $c = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\BreakItDrawer::class);

    $c->call('duplicateWebhook')
        ->assertSeeHtml('wk-breakit__col--naive')->assertSeeHtml('wk-breakit__col--warden')->assertSeeHtml('wk-breakit__big')
        ->assertSee('Naive wallet: wrong')->assertSee('Warden + Kobo: correct')
        ->assertSee('Refused: same payment notification twice')->assertSee('Second delivery: duplicate, ignored');
    $c->call('priceChanged')->assertSee('Refused: the price changed after approval')->assertSee('Check that fired: payload');
    $c->call('accountSwapped')->assertSee('Refused: the payout account was swapped after approval')->assertSee('Check that fired: payout_account');
});

// Review defect 3: "Double release" headed both the two-request list and the result cards. The request list gets its own heading.
it('does not head the two-request list with the same words as the result cards', function () {
    $html = Livewire\Livewire::actingAs(Tests\Support\Judge::make())->test(WardenKobo\Livewire\BreakItDrawer::class)->html();

    expect(substr_count($html, '<h3>Double release</h3>'))->toBe(0)->and($html)->toContain('<h3>The two requests</h3>');
});
