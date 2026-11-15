<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/** A tool that only reads. Its context never carries a DraftGateway. */
#[IsReadOnly(true)]
abstract class ReadTool extends GuardedTool
{
    final protected function offersDraftGateway(): bool
    {
        return false;
    }

    /** Attributes on an abstract parent are not seen by reflection on the subclass, so state them here. */
    public function annotations(): array
    {
        return ['readOnlyHint' => true] + parent::annotations();
    }
}
