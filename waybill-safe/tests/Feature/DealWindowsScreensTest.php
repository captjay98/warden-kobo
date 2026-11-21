<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Workspace\CurrentWorkspace;

// deal-deadlines D2.3 (DL-R6.1 to R6.4) and tour bug B1: every screen reads the deal's own numbers and windows.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

const WK_REFERENCE_NUMBERS = ['155,000', '150,000', '147,750', '145,000', '2,250', '187,000', '182,000', '24 hours', '72 hours'];

function wkOddDeal(array $over = []): array
{
    $judge = Judge::make();
    Judge::enter($judge);
    $input = array_replace(['item' => 'Solar inverter 3kVA', 'price_naira' => '320000', 'carrier_fee_naira' => '8000', 'origin' => 'jibowu', 'destination' => 'kawo', 'dispatch_hours' => '72', 'transit_hours' => '120'], $over);
    $draft = app(DealDrafting::class)->draft($input, DraftOrigin::App);

    return [$judge, $draft];
}

function wkAssertNoReference(string $html): void
{
    $text = html_entity_decode(strip_tags($html));
    foreach (WK_REFERENCE_NUMBERS as $n) {
        expect($text)->not->toContain($n);
    }
}

it('the pay screen shows the deal windows and amounts, and none of the reference numbers', function () {
    [$judge, $draft] = wkOddDeal();
    $html = Livewire::actingAs($judge)->test(\App\Livewire\DealApproval::class, ['token' => $draft->token])->html();

    expect(html_entity_decode(strip_tags($html)))->toContain('3 days')->toContain('5 days')->toContain('2 days')->toContain('₦328,000')->toContain('₦8,000 return fee')->toContain('₦312,000');
    wkAssertNoReference($html);
});

it('the details are one closed disclosure above the pay button', function () {
    [$judge, $draft] = wkOddDeal();
    $html = Livewire::actingAs($judge)->test(\App\Livewire\DealApproval::class, ['token' => $draft->token])->html();
    expect($html)->toContain('<details class="wb-details">')->and(strpos($html, '<details'))->toBeLessThan(strpos($html, 'wire:click="approve"'));
});

it('the tracking and parcel screens read the deal windows too', function () {
    [$judge, $draft] = wkOddDeal();
    Livewire::actingAs($judge)->test(\App\Livewire\DealApproval::class, ['token' => $draft->token])->call('approve');
    $track = Livewire::actingAs($judge)->test(\App\Livewire\DealTracking::class, ['ref' => $draft->ref])->html();
    expect(html_entity_decode(strip_tags($track)))->toContain('3 days')->toContain('5 days');
    wkAssertNoReference($track);

    // The codes screen, before the arrival message is delivered: the deal's pickup window, the deal's own payouts.
    $engine = app(\WardenKobo\Workspace\Engine::class);
    $deal = \WardenKobo\Escrow\Deal::findByDraft($engine->workspaceId(), $draft->id);
    $engine->escrow()->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Dispatch, 'seller', 'b1-d');
    $engine->escrow()->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Arrive, 'carrier', 'b1-a');
    $codes = Livewire::actingAs($judge)->test(\App\Livewire\ParcelArrived::class, ['ref' => $draft->ref])->html();
    expect(html_entity_decode(strip_tags($codes)))->toContain('2 days to check it')->toContain('₦315,200')->toContain('₦312,000');
    wkAssertNoReference($codes);
});

it('a legacy deal shows the config defaults', function () {
    $w = \WardenKobo\Escrow\DealWindows::defaults();
    expect($w->hours('dispatch'))->toBe(24)->and(\WardenKobo\Escrow\WindowWords::duration($w->hours('transit')))->toBe('3 days');
});

it('no view or lang file names an hour or day count for a step', function () {
    $files = [];
    foreach ([resource_path('views'), base_path('lang')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $f) {
            if ($f->isFile()) {
                $files[] = $f->getPathname();
            }
        }
    }
    foreach ($files as $f) {
        expect(preg_match('/\b\d+\s*(hours?|days?)\b/i', (string) file_get_contents($f)))->toBe(0, $f);
    }
});
