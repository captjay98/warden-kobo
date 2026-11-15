<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/** A tool that creates, revises or cancels open drafts through the DraftGateway and nothing else. */
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
abstract class DraftTool extends GuardedTool
{
    final protected function offersDraftGateway(): bool
    {
        return true;
    }

    /** Attributes on an abstract parent are not seen by reflection on the subclass, so state them here. */
    public function annotations(): array
    {
        return ['readOnlyHint' => false, 'destructiveHint' => false, 'openWorldHint' => false] + parent::annotations();
    }
}
