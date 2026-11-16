<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\SampleDealSeeder;
use WardenKobo\Workspace\Workspace;

/** A signed-up judge with a workspace seeded the way a real sign-up seeds it. */
final class Judge
{
    public static function make(string $name = 'Ada'): WkUser
    {
        $ws = Workspace::create(['name' => $name]);
        app(SampleDealSeeder::class)->seed($ws->id);

        return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    }

    public static function enter(WkUser $user): void
    {
        CurrentWorkspace::set((int) $user->workspace_id);
    }
}
