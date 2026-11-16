<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Escrow\PayoutAccounts;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

/** A signed-up judge with a workspace and the sandbox payout accounts of its parties. */
final class Judge
{
    public static function make(string $name = 'Ada'): WkUser
    {
        $ws = Workspace::create(['name' => $name]);
        PayoutAccounts::store($ws->id, "seller:ws{$ws->id}", 'Sample Bank', '0123454417');
        PayoutAccounts::store($ws->id, "carrier:ws{$ws->id}", 'Demo Wallet', '8012345678');

        return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    }

    public static function enter(WkUser $user): void
    {
        CurrentWorkspace::set((int) $user->workspace_id);
    }
}
