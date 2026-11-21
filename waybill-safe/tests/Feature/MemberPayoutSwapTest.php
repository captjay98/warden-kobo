<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\DealApproval;
use App\Livewire\DispatchProof;
use App\Livewire\ResolverPanel;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Escrow\Deal;
use WardenKobo\Livewire\Profile;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Workspace\CurrentWorkspace;

// 17.3 (R21.10, R21.11, R5.3, R8.6): a member's payout account is read live at release. Changing it after approval blocks the payout.

uses(DatabaseMigrations::class);

beforeEach(fn () => Storage::fake('local'));
afterEach(fn () => CurrentWorkspace::clear());

function wkArrivedMemberDeal(): array
{
    $w = Members::trio();
    $draft = Members::draft($w['vendor'], $w['driver']);
    Members::claim($w['buyer'], $draft);
    Livewire::actingAs($w['buyer'])->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($w['vendor'])->test(DispatchProof::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($w['driver'])->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival');

    return $w + ['draft' => $draft, 'deal' => Deal::findByDraft((int) $w['buyer']->workspace_id, $draft->id)];
}

it('saves the vendor\'s payout account from the profile screen and shows it masked', function () {
    $vendor = Members::make('Vendor', account: false);

    Livewire::actingAs($vendor)->test(Profile::class)->set('bank', '058')->set('number', '0123456789')->call('save')->assertHasNoErrors()->assertSee('6789')->assertDontSee('0123456789');

    expect(json_encode(DB::table('wk_payout_accounts')->get()))->not->toContain('0123456789');
    $this->actingAs($vendor)->get('/profile')->assertOk()->assertSee('6789');
});

it('blocks the release when the vendor changes the saved account after approval, and the resolver confirms the new one', function () {
    ['vendor' => $vendor, 'driver' => $driver, 'buyer' => $buyer, 'draft' => $draft, 'deal' => $deal] = wkArrivedMemberDeal();
    $codes = app(PartyGate::class)->issueCodes($buyer, $deal);
    Livewire::actingAs($vendor)->test(Profile::class)->set('bank', '033')->set('number', '9999999999')->call('save');
    $entries = DB::table('kobo_entries')->count();

    Livewire::actingAs($driver)->test(CodeEntryPanel::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSee('payment was stopped');

    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution')
        ->and(DB::table('kobo_entries')->count())->toBe($entries);

    $arbiter = Members::make('Resolver', account: false);
    Members::grant($arbiter, 'resolver');
    $c = Livewire::actingAs($arbiter)->test(ResolverPanel::class, ['ref' => $draft->ref])->assertSeeText('Changed after approval')
        ->set('seller', '147750')->set('carrier', '5000')->set('platform', '2250')->call('resolve')->assertSeeText('Confirm the new account');
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');

    $c->set('confirm', ['seller'])->call('resolve')->assertSee('Resolved');
    expect(DB::table('escrow_deals')->value('state'))->toBe('resolved');
});

it('lets the driver change an account that is not on the deal without blocking anything', function () {
    ['buyer' => $buyer, 'driver' => $driver, 'draft' => $draft, 'deal' => $deal] = wkArrivedMemberDeal();
    $outsider = Members::make('Outsider');
    Livewire::actingAs($outsider)->test(Profile::class)->set('bank', '033')->set('number', '8888888888')->call('save');
    $codes = app(PartyGate::class)->issueCodes($buyer, $deal);

    Livewire::actingAs($driver)->test(CodeEntryPanel::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSee('Released');
    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released');
});

// Tour B7 (rows 74, 75): a payout account change after the link existed. The rule: the account fingerprint approved in the payload is
// compared with the live one at release (R5.3). Paying into the hold is not blocked; the payout is, and the tracking screen says so.
it('B7: a vendor who changes the payout account after the link existed, but before the buyer pays, has the payout stopped at release', function () {
    $w = Members::trio();
    $draft = Members::draft($w['vendor'], $w['driver']);
    Members::claim($w['buyer'], $draft);
    Livewire::actingAs($w['vendor'])->test(Profile::class)->set('bank', '033')->set('number', '9999999999')->call('save'); // after the link, before payment
    Livewire::actingAs($w['buyer'])->test(DealApproval::class, ['ref' => $draft->ref])->call('approve');
    Livewire::actingAs($w['vendor'])->test(DispatchProof::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($w['driver'])->test(ArrivalPanel::class, ['ref' => $draft->ref])->call('logArrival');
    $deal = Deal::findByDraft((int) $w['buyer']->workspace_id, $draft->id);
    $codes = app(PartyGate::class)->issueCodes($w['buyer'], $deal);
    $entries = DB::table('kobo_entries')->count();

    Livewire::actingAs($w['driver'])->test(CodeEntryPanel::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSee('payment was stopped');

    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution')->and(DB::table('kobo_entries')->count())->toBe($entries);
    Livewire::actingAs($w['buyer'])->test(\App\Livewire\DealTracking::class, ['ref' => $draft->ref])->assertSee('Payment stopped')->assertSee('the payout was stopped and nothing was paid out');
});
