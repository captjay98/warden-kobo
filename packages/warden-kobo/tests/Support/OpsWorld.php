<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;

/** Committed rows for the ops panel tests: users of each kind, grants and funded deals per workspace. Use DatabaseMigrations. */
final class OpsWorld
{
    private static int $n = 0;

    public static function clock(): FakeClock
    {
        return new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    }

    /** App key for sessions and the fake clock as the base clock, so sweep-on-read sees the same time as the seeded deals. */
    public static function boot(): FakeClock
    {
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $clock = self::clock();
        app()->instance(Engine::BASE_CLOCK, $clock);

        return $clock;
    }

    public static function user(string $kind, int $workspaceId, array $grants = [], string $name = 'U'): WkUser
    {
        $n = ++self::$n;
        $user = WkUser::forceCreate([
            'name' => $name.$n, 'email' => $kind === 'member' ? null : "u{$n}@example.test", 'password' => 'x', 'kind' => $kind,
            'phone' => $kind === 'member' ? '+23481'.str_pad((string) (20_000_000 + $n), 8, '0', STR_PAD_LEFT) : null,
            'phone_verified_at' => $kind === 'member' ? now() : null, 'workspace_id' => $workspaceId,
        ]);
        foreach ($grants as $role => $scope) {
            DB::table('wk_grants')->insert(['workspace_id' => $workspaceId, 'user_id' => $user->id, 'role' => $role, 'scope_ref' => $scope, 'created_at' => now()]);
        }

        return $user;
    }

    /** @return array{id:int, ref:string} an approved, funded deal of the workspace */
    public static function deal(int $workspaceId, ?FakeClock $clock = null): array
    {
        $warden = new Warden($workspaceId, $clock ?? (app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : self::clock()));
        $draft = $warden->draft(['total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'platform_fee_minor' => 225_000], 'p');
        $deal = $warden->approve($draft, $draft->payloadHash, 'a');

        return ['id' => $deal->id, 'ref' => (string) $draft->ref];
    }
}
