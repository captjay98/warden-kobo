<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Deals\OrderDrafting;
use App\Escrow\PayoutAccounts;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\JudgeLimits;
use WardenKobo\Workspace\SampleDealSeeder;

/**
 * A new judge workspace gets its own "Sample Feed Mill Catalog", farm profile and sandbox payout accounts. Every row is
 * per workspace, so a judge swapping a supplier's account never touches another judge (R16.1).
 */
final class SampleSeeder implements SampleDealSeeder
{
    /** @var list<array{name: string, city: string, bank: string, number: string, items: list<array{0: string, 1: string, 2: string, 3: int}>, delivery: int}> */
    private const SUPPLIERS = [
        ['name' => 'Kano Feed Mill', 'city' => 'Kano', 'bank' => 'Sample Bank', 'number' => '0123454417', 'delivery' => 500_000, 'items' => [
            ['Layer feed, 25 kg bag', 'layer feed', 'Complete layer mash with 16% protein for hens in lay.', 1_820_000],
            ['Broiler starter, 25 kg bag', 'broiler feed', 'Crumble starter for the first three weeks.', 2_050_000],
        ]],
        ['name' => 'Ibadan Agro Feeds', 'city' => 'Ibadan', 'bank' => 'Example Bank', 'number' => '0987651122', 'delivery' => 650_000, 'items' => [
            ['Layer feed, 25 kg bag', 'layer feed', 'Layer mash with added calcium for strong shells.', 1_880_000],
            ['Fish feed, 15 kg bag', 'fish feed', 'Floating 4 mm pellets for catfish.', 2_400_000],
        ]],
        ['name' => 'Jos Grain & Feed', 'city' => 'Jos', 'bank' => 'Trial Bank', 'number' => '2034567890', 'delivery' => 550_000, 'items' => [
            ['Layer feed, 25 kg bag', 'layer feed', 'Budget layer mash, 15% protein.', 1_760_000],
            ['Maize bran, 25 kg bag', 'grain', 'Maize bran for mixing your own ration.', 1_100_000],
        ]],
    ];

    public function seed(int $workspaceId): void
    {
        $now = now();
        self::seedCatalog($workspaceId, true);
        DB::table('farm_profiles')->insert([
            'workspace_id' => $workspaceId, 'farm_name' => 'Ade Poultry Farm', 'limit_minor' => (int) config('inputrun.default_limit_minor'),
            'farm_gate_ref' => "farmgate:ws{$workspaceId}", 'created_at' => $now, 'updated_at' => $now,
        ]);
        PayoutAccounts::store($workspaceId, "farmer:ws{$workspaceId}", 'Demo Money', '5012345678');
        PayoutAccounts::store($workspaceId, "carrier:ws{$workspaceId}", 'Demo Wallet', '8012345678');

        $this->seedReferenceOrder($workspaceId);
    }

    /**
     * The "Sample Feed Mill Catalog" rows of a workspace. A judge's sandbox also gets a seeded payout account per mill; the live
     * workspace does not (a mill's account comes from its own member, R21.10).
     */
    public static function seedCatalog(int $workspaceId, bool $withAccounts): void
    {
        $now = now();
        foreach (self::SUPPLIERS as $s) {
            $ref = 'supplier:'.strtolower(str_replace([' ', '&'], ['-', 'and'], $s['name'])).":ws{$workspaceId}";
            $supplierId = (int) DB::table('suppliers')->insertGetId([
                'workspace_id' => $workspaceId, 'name' => $s['name'], 'city' => $s['city'], 'allowlisted' => true,
                'party_ref' => $ref, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($withAccounts) {
                PayoutAccounts::store($workspaceId, $ref, $s['bank'], $s['number']);
            }
            foreach ($s['items'] as [$name, $category, $description, $price]) {
                DB::table('catalog_items')->insert([
                    'workspace_id' => $workspaceId, 'supplier_id' => $supplierId, 'name' => $name, 'category' => $category,
                    'description' => $description, 'unit' => '25 kg bag', 'unit_price_minor' => $price, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('delivery_options')->insert([
                'workspace_id' => $workspaceId, 'supplier_id' => $supplierId, 'code' => 'standard', 'label' => 'Standard delivery, 3 to 5 days',
                'fee_minor' => $s['delivery'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * One funded reference order: 10 bags of layer feed from Kano Feed Mill plus standard delivery (₦187,000), drafted and
     * approved through the package's public API only (spec issue "Sample deal state", `git show 86c69fb:docs/spec-issues.md`), and only when it fits the
     * judge's live-deal cap.
     */
    private function seedReferenceOrder(int $workspaceId): void
    {
        if (! JudgeLimits::canCreateDeal($workspaceId)) {
            return;
        }

        // Sign-up runs before anyone is signed in, so the engine needs the new workspace named for the length of the seed.
        $previous = CurrentWorkspace::id();
        CurrentWorkspace::set($workspaceId);
        try {
            $item = collect(CatalogQuery::search('layer feed'))->firstWhere('mill', 'Kano Feed Mill');
            $draft = app(OrderDrafting::class)->draft([['item_id' => $item['item_id'], 'qty' => 10]], 'standard', DraftOrigin::App, 'Sample order')['draft'];
            $judge = WkUser::query()->where('workspace_id', $workspaceId)->where('kind', 'judge')->orderBy('id')->first();
            if ($judge !== null) {
                app(PartyGate::class)->approve($judge, $draft, $draft->payloadHash);
            }
        } finally {
            $previous === null ? CurrentWorkspace::clear() : CurrentWorkspace::set($previous);
        }
    }
}
