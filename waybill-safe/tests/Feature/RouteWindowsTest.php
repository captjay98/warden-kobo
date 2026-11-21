<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Deals\Routes;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// deal-deadlines D2.1 (DL-R2.1 to R2.5, R3.2, R4.5)

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkRouteInput(array $over = []): array
{
    return array_replace(['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], $over);
}

it('every park has a region', function () {
    foreach (config('parks.list') as $id => $park) {
        expect($park['region'] ?? null)->toBeIn(['south_west', 'north'], $id);
    }
});

it('each of the 15 routes has one tier and its default lies inside the transit bounds', function () {
    $ids = array_keys(config('parks.list'));
    $routes = 0;
    foreach ($ids as $a) {
        foreach ($ids as $b) {
            if ($a >= $b) {
                continue;
            }
            $routes++;
            expect(Routes::tier($a, $b))->toBeIn(['same_city', 'same_region', 'cross_country'])->and(Routes::tier($a, $b))->toBe(Routes::tier($b, $a));
            $h = Routes::defaultWindows($a, $b)['transit'];
            expect($h >= 12 && $h <= 168)->toBeTrue("{$a} {$b}");
        }
    }
    expect($routes)->toBe(15);
});

it('Jibowu to Ojota is 24 h, Jibowu to Iwo Road 48 h, Jibowu to Kawo 96 h, Utako to Naibawa 48 h', function () {
    expect(Routes::defaultWindows('jibowu', 'ojota')['transit'])->toBe(24)
        ->and(Routes::defaultWindows('jibowu', 'iwo_road')['transit'])->toBe(48)
        ->and(Routes::defaultWindows('jibowu', 'kawo')['transit'])->toBe(96)
        ->and(Routes::defaultWindows('utako', 'naibawa')['transit'])->toBe(48)
        ->and(Routes::defaultWindows('jibowu', 'kawo')['dispatch'])->toBe(24);
});

it('a draft with no times carries the route defaults', function () {
    Judge::enter(Judge::make());
    $p = app(DealDrafting::class)->quote(wkRouteInput())['payload'];
    expect($p['version'])->toBe(2)->and($p['windows_hours']['transit'])->toBe(96)->and($p['windows_hours']['dispatch'])->toBe(24);
    $q = app(DealDrafting::class)->quote(wkRouteInput(['destination' => 'ojota']))['payload'];
    expect($q['windows_hours']['transit'])->toBe(24);
});

it('a vendor time inside the bounds is kept and one outside is refused in plain words with no draft', function () {
    Judge::enter(Judge::make());
    $p = app(DealDrafting::class)->quote(wkRouteInput(['dispatch_hours' => 48, 'transit_hours' => 120]))['payload'];
    expect($p['windows_hours']['dispatch'])->toBe(48)->and($p['windows_hours']['transit'])->toBe(120);
    foreach ([['dispatch_hours' => 5], ['dispatch_hours' => 100], ['transit_hours' => 500], ['transit_hours' => 'soon']] as $bad) {
        try {
            app(DealDrafting::class)->quote(wkRouteInput($bad));
            $this->fail('expected a refusal');
        } catch (InvalidArgumentException $e) {
            expect($e->getMessage())->toMatch('/Choose a (handover|delivery) time between/');
        }
    }
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

it('pickup, return and collection are the config defaults', function () {
    Judge::enter(Judge::make());
    $w = app(DealDrafting::class)->quote(wkRouteInput())['payload']['windows_hours'];
    expect($w['pickup'])->toBe(48)->and($w['return'])->toBe(72)->and($w['collection'])->toBe(48);
});

it('no file under app/ writes deadline_at or reads warden-kobo.deadlines', function () {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path()));
    foreach ($it as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') {
            expect(file_get_contents($f->getPathname()))->not->toContain('deadline_at =')->not->toContain("'deadline_at' =>")->not->toContain('warden-kobo.deadlines');
        }
    }
});
