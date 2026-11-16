<?php

declare(strict_types=1);

use App\Livewire\ArbiterPanel;
use App\Livewire\HaulageCode;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Escrow\Deal;
use WardenKobo\Livewire\Profile;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;

// 18.3 (R21.10, R5.3, R15.4): in the live workspace the mill's and the driver's accounts are their own saved accounts, read live at release.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

it('reads the mill\'s and the driver\'s saved accounts for the order, not a seeded supplier fingerprint', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    \Livewire\Livewire::actingAs($farmer)->test(\App\Livewire\OrderApproval::class, ['ref' => $draft->ref])->call('approve');
    $deal = Deal::findByDraft((int) $farmer->workspace_id, $draft->id);
    $resolver = app(PayoutAccountResolver::class);
    $store = app(\WardenKobo\Accounts\PayoutAccountStore::class);

    expect($resolver->fingerprint((string) $deal->id, 'seller'))->toBe($store->fingerprintFor($team['mill']->id))
        ->and($resolver->fingerprint((string) $deal->id, 'carrier'))->toBe($store->fingerprintFor($team['driver']->id))
        ->and($draft->payload['payout_accounts'])->toBe(['seller' => $store->fingerprintFor($team['mill']->id), 'carrier' => $store->fingerprintFor($team['driver']->id)]);
});

it('blocks the release when the mill changes its saved account after approval, and the arbiter confirms the new one', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(\App\Livewire\OrderApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($team['mill'])->test(\App\Livewire\MillDispatch::class, ['ref' => $draft->ref])
        ->set('photo', \Illuminate\Http\UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($team['driver'])->test(\App\Livewire\HaulageJob::class, ['ref' => $draft->ref])->call('logArrival');
    $deal = Deal::findByDraft((int) $farmer->workspace_id, $draft->id);
    $codes = app(PartyGate::class)->issueCodes($farmer, $deal);

    Livewire::actingAs($team['mill'])->test(Profile::class)->set('bank', '033')->set('number', '9999999999')->call('save');
    $entries = DB::table('kobo_entries')->count();

    Livewire::actingAs($team['driver'])->test(HaulageCode::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSee('payment was stopped');
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution')
        ->and(DB::table('kobo_entries')->count())->toBe($entries);

    $arbiter = Members::make('Arbiter', account: false);
    Members::grant($arbiter, 'resolver');
    $c = Livewire::actingAs($arbiter)->test(ArbiterPanel::class, ['ref' => $draft->ref])->assertSeeText('Changed after approval')
        ->set('buyer', '0')->set('seller', '182000')->set('carrier', '5000')->set('platform', '0')->call('resolve')->assertSeeText('Confirm the new account');
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');

    $c->set('confirm', ['seller'])->call('resolve')->assertSet('done', 'Resolved');
    expect(DB::table('escrow_deals')->value('state'))->toBe('resolved');
});

it('keeps the sandbox\'s seeded supplier accounts for a judge\'s order', function () {
    $judge = Tests\Support\Judge::make();
    $f = Tests\Support\Orders::funded($judge);
    $deal = DB::table('escrow_deals')->value('id');
    $ref = (string) DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref');

    expect(app(PayoutAccountResolver::class)->fingerprint((string) $deal, 'seller'))->toBe(App\Escrow\PayoutAccounts::forParty((int) $judge->workspace_id, $ref)->fingerprint);
});
