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
    $this->actingAs(Judge::make())->get('/console')->assertOk()->assertSee('Break It')->assertSee('Payout account swapped after approval');
});

it('Break It result lines read in naira with the exact kobo beside them', function () {
    $judge = Tests\Support\Judge::make();

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\BreakItDrawer::class)->call('duplicateWebhook')
        ->assertSee('₦374,000 (37,400,000 kobo)')->assertSee('should be ₦187,000 (18,700,000 kobo)');
});
