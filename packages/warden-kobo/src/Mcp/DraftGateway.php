<?php

declare(strict_types=1);

namespace WardenKobo\Mcp;

use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Draft;

/** The only door from a tool to the gate: create, preview and cancel open drafts (design 19.2). */
interface DraftGateway
{
    /** @param array<string, mixed> $input */
    public function draft(array $input, DraftOrigin $origin, ?string $ref = null): Draft;

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function preview(array $input): array;

    public function cancel(Draft $draft, DraftOrigin $origin, ?string $replacedByRef = null): void;
}
