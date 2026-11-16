<?php

declare(strict_types=1);

use App\Catalog\CatalogQuery;
use App\Escrow\PayoutAccounts;
use App\Support\RoleLabel;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\JudgeSignup;

// 11.1 (R3.2, R15.2, R17.4): roles, escrow config (0 bps), the seeded "Sample Feed Mill Catalog", the app's resolver.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('labels every neutral role the InputRun way', function (string $role, string $label) {
    expect(RoleLabel::for($role))->toBe($label);
})->with([
    ['proposer', 'AI Buying Agent'], ['approver', 'Farmer'], ['seller', 'Feed Mill'], ['carrier', 'Haulage Truck Driver'],
    ['origin', 'Feed Mill Depot'], ['destination', 'Farm Gate'], ['resolver', 'Platform Arbiter'],
]);

it('charges no platform fee', function () {
    expect(config('escrow.fee_bps'))->toBe(0)->and(config('escrow.sample'))->toBe(['item_minor' => 18_200_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => 0]);
});

it('a real judge sign-up seeds the catalog, the farm profile, delivery and payout accounts into its own workspace', function () {
    config()->set('warden-kobo.judge.access_code', 'code-1');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');

    $a = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');
    $b = app(JudgeSignup::class)->signUp('code-1', 'Bola', 'password-one', '127.0.0.1');

    foreach ([$a, $b] as $account) {
        $ws = $account->workspaceId;
        expect(DB::table('suppliers')->where('workspace_id', $ws)->count())->toBe(3)
            ->and(DB::table('suppliers')->where('workspace_id', $ws)->where('allowlisted', true)->count())->toBe(3)
            ->and((int) DB::table('farm_profiles')->where('workspace_id', $ws)->value('limit_minor'))->toBe(19_000_000)
            ->and(DB::table('farm_profiles')->where('workspace_id', $ws)->value('farm_gate_ref'))->not->toBeNull()
            ->and(PayoutAccounts::forParty($ws, "farmer:ws{$ws}"))->not->toBeNull()
            ->and(PayoutAccounts::forParty($ws, "carrier:ws{$ws}"))->not->toBeNull();
    }
    expect(DB::table('suppliers')->pluck('id')->unique()->count())->toBe(6);
});

it('the reference supplier sells layer feed at ₦18,200 a bag and delivers for ₦5,000', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $item = collect(CatalogQuery::search('layer feed'))->firstWhere('supplier', 'Kano Feed Mill');
    $delivery = DB::table('delivery_options')->where('supplier_id', $item['supplier_id'])->where('code', 'standard')->first();

    expect($item['unit_price_minor'])->toBe(1_820_000)->and($item['supplier'])->toBe('Kano Feed Mill')
        ->and($item['catalog'])->toBe('Sample Feed Mill Catalog')
        ->and((int) $delivery->fee_minor)->toBe(500_000);
});

it('gives each supplier its own payout account and fingerprint', function () {
    $judge = Judge::make();
    $ws = (int) $judge->workspace_id;

    $prints = DB::table('suppliers')->where('workspace_id', $ws)->get()->map(fn ($s) => PayoutAccounts::forParty($ws, $s->party_ref)->fingerprint);

    expect($prints->unique()->count())->toBe(3);
});
