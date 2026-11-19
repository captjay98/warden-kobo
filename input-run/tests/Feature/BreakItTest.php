<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Judge;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Workspace\CurrentWorkspace;

// 13.2 to 13.5 (R16.6): Break It in InputRun, on a 10-bag order and the Kano Feed Mill's payout account.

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

    expect($dup['naive']['buyer_wallet_minor'])->toBe(2 * 18_700_000)->and($dup['warden']['webhook_rows'])->toBe(1)->and($dup['warden']['ledger_entries_after'])->toBe($dup['warden']['ledger_entries_before'])
        ->and($price['warden']['refused_by'])->toBe('payload')
        ->and($swap['warden']['refused_by'])->toBe('payout_account')->and($swap['naive']['paid_wallet_minor'])->toBe(18_700_000);
});

it('the console offers the Break It drawer', function () {
    $this->actingAs(Judge::make())->get('/console')->assertOk()->assertSee('Break It')->assertSee('Account swapped');
});

it('Break It result lines read in naira with the exact kobo beside them', function () {
    $judge = Tests\Support\Judge::make();

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\BreakItDrawer::class)->call('duplicateWebhook')
        ->assertSee(['₦374,000', '37,400,000 kobo', 'it should be ₦187,000 (18,700,000 kobo)', '₦187,000', '18,700,000 kobo']);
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
