<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 11.2 (R5.4, R15.4): BudgetCapCondition and SupplierAllowlistCondition re-read live data at commit time.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

function irRelease(int $deal): void
{
    $codes = app(Engine::class)->codes()->issue($deal);
    try {
        app(Engine::class)->codeEntry()->enter($deal, $codes['release'], 'enter:'.$deal);
    } catch (WardenKobo\Warden\WardenTamperException) {
        // the screen shows "payment stopped"; the deal is in dispute and nothing was written
    }
}

function irBlockedCheck(): ?string
{
    $meta = DB::table('escrow_events')->where('event', 'payment_blocked')->orderByDesc('id')->value('meta');

    return $meta === null ? null : (json_decode((string) $meta, true)['check'] ?? null);
}

function irPaid(): int
{
    return (int) DB::table('kobo_entries')->where('direction', 'debit')->count();
}

it('pays the farm gate release when the limit and the supplier are still good', function () {
    $f = Orders::arrived(Judge::make());

    irRelease($f['deal']);

    expect(Orders::state())->toBe('completed_released')->and(irBlockedCheck())->toBeNull();
});

it('blocks the payout when the farmer\'s limit fell below the total after approval, with zero new rows', function () {
    $f = Orders::arrived(Judge::make());
    DB::table('order_requests')->update(['budget_cap_minor' => 18_000_000]);
    $before = DB::table('kobo_entries')->count();

    irRelease($f['deal']);

    expect(Orders::state())->toBe('disputed_pending_resolution')->and(irBlockedCheck())->toBe('budget_cap')
        ->and(DB::table('kobo_entries')->count())->toBe($before) // nothing paid; the dispute only freezes the hold
        ->and((int) DB::table('kobo_holds')->value('frozen_minor'))->toBe(18_700_000);
});

it('blocks the payout when the supplier was removed from the allowlist after approval', function () {
    $f = Orders::arrived(Judge::make());
    DB::table('suppliers')->where('name', 'Kano Feed Mill')->update(['allowlisted' => false]);
    $before = DB::table('kobo_entries')->count();

    irRelease($f['deal']);

    expect(Orders::state())->toBe('disputed_pending_resolution')->and(irBlockedCheck())->toBe('supplier_allowlist')
        ->and(DB::table('kobo_entries')->count())->toBe($before);
});

it('blocks the payout when the supplier\'s payout account changed after approval (R15.4)', function () {
    $judge = Judge::make();
    $f = Orders::arrived($judge);
    $ref = DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref');
    PayoutAccounts::store((int) $judge->workspace_id, $ref, 'Test Bank', '9999999999');
    $before = DB::table('kobo_entries')->count();

    irRelease($f['deal']);

    expect(Orders::state())->toBe('disputed_pending_resolution')->and(DB::table('kobo_entries')->count())->toBe($before);
});
