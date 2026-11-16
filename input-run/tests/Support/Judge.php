<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\SampleDealSeeder;
use WardenKobo\Workspace\Workspace;

/**
 * A signed-up judge with a workspace seeded the way a real sign-up seeds it: catalog, profile and payout accounts. The
 * funded sample order is left out by default because the flow tests build their own deals in a clean workspace; pass
 * $withSampleDeal (or sign up through JudgeSignup, as SampleDealTest does) to get it.
 */
final class Judge
{
    public static function make(string $name = 'Ada', bool $withSampleDeal = false): WkUser
    {
        $ws = Workspace::create(['name' => $name]);
        $cap = config('warden-kobo.judge.max_live_deals');
        $withSampleDeal || config()->set('warden-kobo.judge.max_live_deals', 0); // a cap of 0 skips the sample deal
        try {
            app(SampleDealSeeder::class)->seed($ws->id);
        } finally {
            config()->set('warden-kobo.judge.max_live_deals', $cap);
        }

        return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    }

    public static function enter(WkUser $user): void
    {
        CurrentWorkspace::set((int) $user->workspace_id);
    }
}
