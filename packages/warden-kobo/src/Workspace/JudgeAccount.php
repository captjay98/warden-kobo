<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

/** A signed-up judge: the user row and the workspace that is theirs alone (R16.11). */
final readonly class JudgeAccount
{
    public function __construct(public int $userId, public int $workspaceId, public string $name)
    {
    }
}
