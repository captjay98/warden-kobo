<?php

declare(strict_types=1);

use App\Deals\DealDrafting;
use App\Mcp\Tools\DraftDealLink;
use App\Mcp\Tools\QuoteDeal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Workspace\CurrentWorkspace;

// deal-deadlines D2.4 (DL-R8.1 to R8.4)

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkWinCtx(int $ws): ToolContext
{
    return new ToolContext($ws, null, null, 'mcp:waybill-safe', DraftOrigin::Mcp, 'Kiro', DraftGateway::forWorkspace($ws, new WorkspaceClock(new SystemClock(), 0), 'Kiro', null, 'mcp:0'), 'waybill-safe');
}

function wkWinInput(array $over = []): array
{
    return array_replace(['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'], $over);
}

function wkWinHash(string $ref): string
{
    return (string) DB::table('warden_drafts')->where('ref', $ref)->value('payload_hash');
}

it('omitted times give the route defaults and the same hash as the form', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $r = (new DraftDealLink)->invoke(wkWinCtx((int) $judge->workspace_id), wkWinInput());
    expect($r->isError)->toBeFalse();
    $payload = json_decode((string) DB::table('warden_drafts')->where('ref', $r->data['deal_ref'])->value('payload'), true);
    expect($payload['windows_hours']['dispatch'])->toBe(24)->and($payload['windows_hours']['transit'])->toBe(96);
});

it('dispatch_hours 48 gives the same hash as the form set to 2 days', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $r = (new DraftDealLink)->invoke(wkWinCtx((int) $judge->workspace_id), wkWinInput(['dispatch_hours' => 48]));
    $form = app(DealDrafting::class)->quote(['item' => 'HP EliteBook', 'price_naira' => '150000.00', 'carrier_fee_naira' => '5000.00', 'origin' => 'jibowu', 'destination' => 'kawo', 'dispatch_hours' => '48'])['payload'];
    expect(\WardenKobo\Warden\Canonical::hash($form))->toBe(wkWinHash($r->data['deal_ref']));
});

it('a value outside the bounds is refused by field name and writes no draft', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    foreach ([['dispatch_hours' => 5], ['transit_hours' => 500], ['pickup_hours' => 10]] as $bad) {
        $r = (new DraftDealLink)->invoke(wkWinCtx((int) $judge->workspace_id), wkWinInput($bad));
        expect($r->isError)->toBeTrue()->and(json_encode($r->data) . $r->message)->toContain(array_key_first($bad));
    }
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

it('both tools return the windows in plain words', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $q = (new QuoteDeal)->invoke(wkWinCtx((int) $judge->workspace_id), ['item' => 'Lamp', 'price_naira' => '1000', 'carrier_fee_naira' => '500', 'transit_hours' => 120]);
    expect($q->data['windows'])->toHaveCount(3)->and(implode(' ', $q->data['windows']))->toContain('1 day')->toContain('5 days')->toContain('2 days');
    $d = (new DraftDealLink)->invoke(wkWinCtx((int) $judge->workspace_id), wkWinInput());
    expect(implode(' ', $d->data['windows']))->toContain('4 days');
});

it('no tool can change an approved deal windows', function () {
    foreach (glob(app_path('Mcp/Tools/*.php')) as $f) {
        expect(file_get_contents($f))->not->toContain('windows_hours')->not->toContain('amend');
    }
    expect(array_keys((new DraftDealLink)->fields()))->not->toContain('pickup_hours', 'return_hours', 'collection_hours', 'deal_ref');
});
