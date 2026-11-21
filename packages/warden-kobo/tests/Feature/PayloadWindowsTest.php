<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\InvalidWindowException;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Tests\Support\WindowDeals;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// deal-deadlines D1.2 (DL-R1.1, R1.2, R3.4)

uses(DatabaseMigrations::class);

it('previewPayload writes version 2 and all five windows', function () {
    $p = Warden::previewPayload(WindowDeals::input(['transit' => 96]));
    expect($p['version'])->toBe(2)
        ->and($p['windows_hours'])->toBe(['collection' => 48, 'dispatch' => 24, 'pickup' => 48, 'return' => 72, 'transit' => 96]);
});

it('a window outside its bounds throws and writes no row', function () {
    $w = Workspace::create(['name' => 'w']);
    $before = DB::table('warden_drafts')->count();
    expect(fn () => Warden::previewPayload(WindowDeals::input(['transit' => 500])))->toThrow(InvalidWindowException::class);
    expect(fn () => (new Warden($w->id, $w->clock(new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')))))->draft(Warden::previewPayload(WindowDeals::input(['dispatch' => 1])), 'p'))->toThrow(InvalidWindowException::class);
    expect(DB::table('warden_drafts')->count())->toBe($before);
});

it('a preview of a preview is unchanged', function () {
    $p = Warden::previewPayload(WindowDeals::input(['transit' => 120, 'dispatch' => 36]));
    expect(Warden::previewPayload($p))->toBe($p);
});

it('changing one window changes the hash', function () {
    $a = Canonical::hash(Warden::previewPayload(WindowDeals::input(['transit' => 96])));
    $b = Canonical::hash(Warden::previewPayload(WindowDeals::input(['transit' => 97])));
    $c = Canonical::hash(Warden::previewPayload(WindowDeals::input(['transit' => 96])));
    expect($a)->not->toBe($b)->and($a)->toBe($c);
});

it('the DraftGateway refuses a bad window with zero draft rows', function () {
    $w = Workspace::create(['name' => 'w']);
    $gw = DraftGateway::forWorkspace($w->id, $w->clock(new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))), 'test', null, 'p');
    foreach ([['transit' => 169], ['dispatch' => '24'], ['bogus' => 3], ['pickup' => 10]] as $bad) {
        expect(fn () => $gw->draft(WindowDeals::input($bad), DraftOrigin::Mcp))->toThrow(InvalidWindowException::class);
    }
    expect(DB::table('warden_drafts')->count())->toBe(0);
});
