<?php

declare(strict_types=1);

use App\Livewire\AgentChat;
use App\Livewire\MillDispatch;
use App\Livewire\OrderApproval;
use App\Livewire\OrderTracking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Members;
use WardenKobo\Workspace\CurrentWorkspace;

// Desktop layouts (owner review, 20 Nov 2026: "very narrow on PC"). 390px first; from 1024px the shell is full width and each screen
// has a real layout. The widths themselves are checked in the browser (e2e/support/ui-input-run.ts); this checks the structure.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

$css = fn (): string => (string) file_get_contents(resource_path('css/app.css'));

it('no longer caps the page shell at a phone width; header, nav and footer line up with a wide content column', function () use ($css) {
    $shell = [];
    preg_match('/\.ir-app \{[^}]*\}/', $css(), $shell);

    expect($shell[0])->not->toContain('max-width')->toContain('--ir-gutter')
        ->and($css())->toMatch('/\.ir-bar \{[^}]*var\(--ir-gutter/')
        ->and($css())->toMatch('/\.ir-footer \{[^}]*var\(--ir-gutter/')
        ->and($css())->toContain('@media (min-width: 1024px)');
});

it('sets account forms beside a short product panel with the exact-order approval card', function () {
    $html = (string) $this->get(route('warden-kobo.member.signup'))->assertOk()->getContent();

    expect($html)->toContain('ir-account-grid')->toContain('ir-primary')->toContain('class="ir-product"')
        ->toContain('Approve this exact order')->toContain('Deal fingerprint')->toContain('Sample Feed Mill Catalog');
});

it('uses the same two-column layout for judge sign-up and sign-in', function (string $route) {
    $html = (string) $this->get(route($route))->assertOk()->getContent();

    expect($html)->toContain('ir-account-grid')->toContain('class="ir-product"');
})->with(['warden-kobo.judge.signup', 'warden-kobo.judge.login']);

it('lists My orders with column names: order, role, state, amount, next step', function () {
    $farmer = Members::farmer('Ada');
    Members::mill();
    Members::order($farmer);

    $html = (string) $this->actingAs($farmer)->get('/orders')->assertOk()->getContent();

    expect($html)->toContain('ir-orders')->toContain('ir-table-head');
    foreach (['Order', 'Your role', 'State', 'Amount', 'Next step'] as $col) {
        expect($html)->toContain("<span>{$col}</span>");
    }
});

it('draws the chat as a wide conversation with the latest drafted order beside it', function () {
    $farmer = Members::farmer('Ada');

    Livewire::actingAs($farmer)->test(AgentChat::class)
        ->assertSeeHtml('ir-chat-cols')->assertSeeHtml('ir-chat-side')
        ->assertSee('Latest drafted order')->assertSee('Nothing is paid until you approve it');
});

it('puts each role screen in a main action column and a side column with the order', function () {
    $farmer = Members::farmer('Ada');
    $team = Members::mill();
    $draft = Members::order($farmer);

    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])
        ->assertSeeHtml('ir-page__main ir-primary')->assertSeeHtml('ir-page__side')->call('approve');
    Livewire::actingAs($farmer)->test(OrderTracking::class, ['ref' => $draft->ref])
        ->assertSeeHtml('ir-page__main ir-primary')->assertSeeHtml('ir-page__side');
    Livewire::actingAs($team['mill'])->test(MillDispatch::class, ['ref' => $draft->ref])
        ->assertSeeHtml('ir-page__side')->assertSee('IR-'.$draft->ref)->assertSee('Kano Feed Mill');
});

it('gives the inbox, My drivers and About a wide main column', function () {
    $farmer = Members::farmer('Ada');

    expect((string) $this->actingAs($farmer)->get('/inbox')->getContent())->toContain('ir-primary')
        ->and((string) $this->actingAs($farmer)->get('/drivers')->getContent())->toContain('ir-drivers ir-primary')
        ->and((string) $this->get('/about')->getContent())->toContain('ir-page__main ir-primary');
});
