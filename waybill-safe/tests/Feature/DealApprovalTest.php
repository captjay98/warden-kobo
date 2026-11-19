<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Livewire\DealApproval;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Canonical;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 10.3 (R14.2, R5.2): the buyer sees the exact terms and fingerprint, and approving funds ₦155,000.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkDraftFor($judge, DraftOrigin $origin = DraftOrigin::App, ?string $label = null)
{
    Judge::enter($judge);

    return app(DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], $origin, $label);
}

it('shows the exact terms, the route, the fingerprint and the pay button', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);

    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])
        ->assertSee('HP EliteBook 840 G8')->assertSee('Jibowu')->assertSee('Kawo')
        ->assertSee('₦150,000')->assertSee('₦5,000')->assertSee('₦155,000')
        ->assertSee('Deal fingerprint')->assertSee(Canonical::shortHash($draft->payloadHash))
        ->assertSee('Pay ₦155,000 into hold')->assertSee('₦145,000');
});

it('approving funds the hold with 15,500,000 kobo and moves to funded', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);

    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])->call('approve')->assertSee('Your ₦155,000 is held');

    expect(DB::table('escrow_deals')->value('state'))->toBe('funded')
        ->and((int) DB::table('kobo_holds')->value('placed_minor'))->toBe(15_500_000)
        ->and(DB::table('warden_approvals')->value('approver_ref'))->toBe("user:{$judge->id}");
});

it('refuses a payload changed before approval and funds nothing', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);
    $c = Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token]);
    DB::statement("UPDATE warden_drafts SET payload = jsonb_set(payload, '{item,amount_minor}', '1') WHERE id = ?", [$draft->id]);

    $c->call('approve')->assertSee('These terms changed after you opened them');

    expect(DB::table('escrow_deals')->count())->toBe(0)->and(DB::table('kobo_holds')->count())->toBe(0);
});

it('says when the draft came from the vendor\'s connected AI', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge, DraftOrigin::Mcp, 'Ada <b>AI</b>');

    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])
        ->assertSee('Drafted by your connected AI (Ada <b>AI</b>)', escape: true)->assertDontSee('<b>AI</b>', escape: false);
});

it('another workspace\'s link is not found', function () {
    $a = Judge::make('A');
    $draft = wkDraftFor($a);
    CurrentWorkspace::clear();
    $b = Judge::make('B');

    $this->actingAs($b)->get('/d/'.$draft->token)->assertNotFound();
    $this->actingAs($a)->get('/d/'.$draft->token)->assertOk();
});

it('shows a client name with markup as text on B1 (R20.18)', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge, DraftOrigin::Mcp, '<img src=x onerror=alert(1)>');

    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])
        ->assertSee('Drafted by your connected AI (&lt;img src=x onerror=alert(1)&gt;)', escape: false)
        ->assertDontSee('<img src=x', escape: false);
});

it('a cancelled deal link shows no pay button, only why', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);
    app(Engine::class)->warden()->cancelDraft($draft, 'seller', 'c1');

    $this->actingAs($judge)->get('/d/'.$draft->token)->assertOk()->assertSee('was cancelled')->assertDontSee('into hold');
});

// Review defect 1: the pay screen keeps one short line about the return fee; the full rule (R14.5) is moved to About this demo.
it('keeps one short return-fee line above the pay button and moves the full rule to About this demo', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);

    $c = Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])
        ->assertDontSee('vetted merchants')->assertDontSee('frictionless')
        ->assertSeeHtml('href="'.url('/about').'#return-fee"');
    expect(substr_count($c->html(), 'wb-return-fee'))->toBe(1);

    $about = (string) $this->get('/about')->assertOk()->getContent();
    expect($about)->toContain('id="return-fee"')->and($about)->toContain('In production with vetted merchants')
        ->and(trim(strip_tags(view('partials.return-fee-rule')->render())))->toContain('₦5,000 return haulage fee');
});

it('separates the fingerprint from the sentence that follows it', function () {
    $judge = Judge::make();
    $draft = wkDraftFor($judge);

    $html = Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $draft->token])->html();

    expect($html)->toMatch('/<\/span>\s*<\/span>\s*<\/p>\s*<p class="wb-muted wb-agree">/');
});
