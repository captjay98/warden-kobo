<?php

declare(strict_types=1);

namespace App\Escrow;

use WardenKobo\Workspace\SampleDealSeeder;

/** A new judge workspace starts with the vendor's and the driver's sandbox payout accounts (no real bank is involved). */
final class SandboxAccountsSeeder implements SampleDealSeeder
{
    public function seed(int $workspaceId): void
    {
        PayoutAccounts::store($workspaceId, "seller:ws{$workspaceId}", 'GTBank', '0123454417');
        PayoutAccounts::store($workspaceId, "carrier:ws{$workspaceId}", 'Opay', '8012345678');
    }
}
