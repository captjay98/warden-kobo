<?php

declare(strict_types=1);

use App\Livewire\DepotReturn;
use App\Livewire\OrderApproval;
use App\Livewire\OrderTracking;
use App\Livewire\MillCollection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Workspace\CurrentWorkspace;

// deal-deadlines D3.1 (DL-R9.1 to R9.4) and tour bug B1 for InputRun

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

const IR_REFERENCE_NUMBERS = ['187,000', '182,000', '177,000', '155,000', '150,000', '24 hours', '72 hours', '48 hours'];

function irNoReference(string $html): void
{
    $text = html_entity_decode(strip_tags($html));
    foreach (IR_REFERENCE_NUMBERS as $n) {
        expect($text)->not->toContain($n);
    }
}

it('every new order payload has version 2 and the five config defaults', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $p = Orders::draft(7)->payload;
    expect($p['version'])->toBe(2)->and($p['windows_hours'])->toEqual(['collection' => 48, 'dispatch' => 24, 'pickup' => 48, 'return' => 72, 'transit' => 72]);
});

it('draft_order or revise_order with windows_hours or transit_hours is refused by field name', function () {
    foreach (glob(app_path('Mcp/Tools/*.php')) as $f) {
        expect(file_get_contents($f))->not->toContain('transit_hours')->not->toContain('dispatch_hours');
    }
    $judge = Judge::make();
    Judge::enter($judge);
    $tool = new \App\Mcp\Tools\DraftOrder;
    expect(array_keys($tool->fields()))->not->toContain('windows_hours', 'transit_hours', 'dispatch_hours');
    $r = $tool->invoke(\Tests\Support\Mcp::context((int) $judge->workspace_id), ['lines' => [['item_id' => Orders::itemId(), 'qty' => 1]], 'delivery_option' => 'standard', 'transit_hours' => 120]);
    expect($r->isError)->toBeTrue()->and(json_encode($r->data).$r->message)->toContain('transit_hours');
});

it('the approve screen shows the order windows above the approve button, and no reference number', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = Orders::draft(7);
    $html = Livewire::actingAs($judge)->test(OrderApproval::class, ['token' => $draft->token])->html();
    $text = html_entity_decode(strip_tags($html));
    expect($text)->toContain('1 day')->toContain('3 days')->toContain('2 days')
        ->and(strpos($html, '<details'))->toBeLessThan(strpos($html, 'wire:click="approve"'));
    irNoReference($html);
});

it('tracking and the depot-return line read the deal windows', function () {
    $judge = Judge::make();
    $f = Orders::funded($judge, 7);
    Orders::walk($f['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier']]);
    $ref = (string) $f['draft']->ref;
    $track = Livewire::actingAs($judge)->test(OrderTracking::class, ['ref' => $ref])->html();
    expect(html_entity_decode(strip_tags($track)))->toContain('3 days');
    irNoReference($track);
    $return = Livewire::actingAs($judge)->test(DepotReturn::class, ['ref' => $ref])->call('logReturn')->html();
    expect(html_entity_decode(strip_tags($return)))->toContain('2 days');
    $collect = Livewire::actingAs($judge)->test(MillCollection::class, ['ref' => $ref])->html();
    irNoReference($collect);
});

it('no view or lang file except landing.php names an hour or day count for a step', function () {
    foreach ([resource_path('views'), base_path('lang')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $f) {
            if ($f->isFile() && ! in_array($f->getFilename(), ['landing.php'], true)) {
                expect(preg_match('/\b\d+\s*(hours?|days?)\b/i', (string) file_get_contents($f->getPathname())))->toBe(0, $f->getPathname());
            }
        }
    }
});

it('the route list gains no window editing route', function () {
    foreach (app('router')->getRoutes() as $route) {
        expect($route->uri())->not->toContain('window')->not->toContain('deadline');
    }
});
