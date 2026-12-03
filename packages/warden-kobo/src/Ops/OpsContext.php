<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\Clocks;

/** Who is looking and in which workspace. The workspace always comes from the signed-in user, never from the request. */
final readonly class OpsContext
{
    public function __construct(
        public int $workspaceId,
        public WkUser $user,
        public Clock $clock,
        public bool $canAdminister,
    ) {
    }

    public static function for(WkUser $user, bool $canAdminister): self
    {
        $workspaceId = (int) $user->workspace_id;

        return new self($workspaceId, $user, Clocks::forWorkspace($workspaceId), $canAdminister);
    }
}
