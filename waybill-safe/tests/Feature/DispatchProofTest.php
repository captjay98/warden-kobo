<?php

declare(strict_types=1);

use App\Livewire\DispatchProof;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// 10.4 (R14.3): dispatch proof with the fixed label, validated private upload, signed route; dispatch moves the deal.

uses(DatabaseMigrations::class);

beforeEach(fn () => Storage::fake('local'));
afterEach(fn () => CurrentWorkspace::clear());

it('shows the fixed label', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);

    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $d['draft']->ref])
        ->assertSee('Dispatch proof: shows the parcel entered transit, not what is inside');
});

it('stores the photo privately, records the proof and dispatches the deal', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);

    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $d['draft']->ref])
        ->set('photo', UploadedFile::fake()->image('ticket.jpg', 800, 600)->size(400))
        ->set('sealed', true)->set('carrier_phone', '08012345678')
        ->call('submit')->assertHasNoErrors()->assertSee('Sent');

    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched');
    $proof = json_decode((string) DB::table('escrow_proofs')->value('meta'), true);
    expect($proof['sealed'])->toBeTrue()->and($proof['carrier_phone'])->toBe('08012345678')
        ->and($proof['photo_path'])->toStartWith("proofs/ws{$judge->workspace_id}/");
    Storage::disk('local')->assertExists($proof['photo_path']);
    expect(str_starts_with(Storage::disk('local')->path($proof['photo_path']), public_path()))->toBeFalse();
});

it('refuses a file that is not JPEG or PNG, and one over 5 MB', function (UploadedFile $file) {
    $judge = Judge::make();
    $d = Deals::funded($judge);

    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $d['draft']->ref])
        ->set('photo', $file)->set('sealed', true)->set('carrier_phone', '08012345678')
        ->call('submit')->assertHasErrors('photo');

    expect(DB::table('escrow_deals')->value('state'))->toBe('funded')->and(DB::table('escrow_proofs')->count())->toBe(0);
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('ticket.pdf', 100, 'application/pdf'),
    'gif' => fn () => UploadedFile::fake()->image('ticket.gif'),
    'too big' => fn () => UploadedFile::fake()->image('ticket.jpg')->size(5121),
]);

it('requires the sealed confirmation and a phone number', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);

    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $d['draft']->ref])
        ->set('photo', UploadedFile::fake()->image('t.png'))->call('submit')->assertHasErrors(['sealed', 'carrier_phone']);
});

it('serves the photo only through a signed route in the same workspace', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);
    Livewire::actingAs($judge)->test(DispatchProof::class, ['ref' => $d['draft']->ref])
        ->set('photo', UploadedFile::fake()->image('ticket.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    $id = (int) DB::table('escrow_proofs')->value('id');
    CurrentWorkspace::clear();

    $signed = \Illuminate\Support\Facades\URL::temporarySignedRoute('proofs.photo', now()->addMinutes(10), ['proof' => $id]);
    $this->actingAs($judge)->get($signed)->assertOk();
    $this->actingAs($judge)->get(route('proofs.photo', ['proof' => $id]))->assertForbidden();
    $this->actingAs(Judge::make('Other'))->get($signed)->assertNotFound();
});
