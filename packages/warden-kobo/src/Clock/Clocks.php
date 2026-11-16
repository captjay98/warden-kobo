<?php

declare(strict_types=1);

namespace WardenKobo\Clock;

use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

/** The real clock (tests bind a FakeClock at Engine::BASE_CLOCK) and each workspace's own clock on top of it. */
final class Clocks
{
    public static function base(): Clock
    {
        return app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : new SystemClock();
    }

    public static function forWorkspace(int $workspaceId): Clock
    {
        return Workspace::findOrFail($workspaceId)->clock(self::base());
    }
}
