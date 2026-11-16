<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use App\Livewire\OrderTracking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// F5 (R19.5, R19.8, R15.4, R19.11): payment blocked. Driven by the recorded payment_blocked event, with an icon and a label.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

function irBlockRelease(int $deal): void
{
    $codes = app(Engine::class)->codes()->issue($deal);
    try {
        app(Engine::class)->codeEntry()->enter($deal, $codes['release'], 'enter:'.$deal);
    } catch (WardenKobo\Warden\WardenTamperException) {
    }
}

it('says the mill\'s account changed, shows the account approved and the account now, and that nothing was paid', function () {
    $judge = Judge::make();
    $f = Orders::arrived($judge);
    $ref = DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref');
    PayoutAccounts::store((int) $judge->workspace_id, $ref, 'Test Bank', '9999999999');
    irBlockRelease($f['deal']);

    Livewire::actingAs($judge)->test(OrderTracking::class, ['ref' => $f['draft']->ref])
        ->assertSee('We stopped this payment')->assertSee('Nothing was paid')->assertSee('account changed after you approved')
        ->assertSee('You approved')->assertSee('Sample Bank ••••4417')->assertSee('Account now')->assertSee('Test Bank ••••9999')
        ->assertSee('Payment blocked')->assertDontSee('9999999999');
});

it('names the limit when that was the check that stopped it', function () {
    $judge = Judge::make();
    $f = Orders::arrived($judge);
    DB::table('order_requests')->update(['budget_cap_minor' => 18_000_000]);
    irBlockRelease($f['deal']);

    Livewire::actingAs($judge)->test(OrderTracking::class, ['ref' => $f['draft']->ref])
        ->assertSee('We stopped this payment')->assertSee('over your limit')->assertDontSee('Account now');
});
