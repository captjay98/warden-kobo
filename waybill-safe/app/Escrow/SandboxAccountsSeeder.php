<?php

declare(strict_types=1);

namespace App\Escrow;

use App\Deals\DealDrafting;
use WardenKobo\Auth\WkUser;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\JudgeLimits;
use WardenKobo\Workspace\SampleDealSeeder;

/**
 * A new judge workspace starts with the vendor's and the driver's sandbox payout accounts (no real bank is involved) and
 * one funded reference deal: item ₦150,000 + driver fee ₦5,000, Jibowu to Kawo. The deal is drafted and approved through
 * the package's public API only (spec issue "Sample deal state", `git show 86c69fb:docs/spec-issues.md`), and only when it fits the judge's live-deal cap.
 */
final class SandboxAccountsSeeder implements SampleDealSeeder
{
    public function seed(int $workspaceId): void
    {
        PayoutAccounts::store($workspaceId, "seller:ws{$workspaceId}", 'Sample Bank', '0123454417');
        PayoutAccounts::store($workspaceId, "carrier:ws{$workspaceId}", 'Demo Wallet', '8012345678');

        if (! JudgeLimits::canCreateDeal($workspaceId)) {
            return;
        }

        // Sign-up runs before anyone is signed in, so the engine needs the new workspace named for the length of the seed.
        $previous = CurrentWorkspace::id();
        CurrentWorkspace::set($workspaceId);
        try {
            $draft = app(DealDrafting::class)->draft([
                'item' => 'Sample parcel', 'price_naira' => '150000', 'carrier_fee_naira' => '5000',
                'origin' => 'jibowu', 'destination' => 'kawo',
            ], DraftOrigin::App);
            $judge = WkUser::query()->where('workspace_id', $workspaceId)->where('kind', 'judge')->orderBy('id')->first();
            if ($judge !== null) {
                app(PartyGate::class)->approve($judge, $draft, $draft->payloadHash);
            }
        } finally {
            $previous === null ? CurrentWorkspace::clear() : CurrentWorkspace::set($previous);
        }
    }
}
