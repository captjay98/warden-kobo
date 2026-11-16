<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Gateway;

use WardenKobo\Clock\Clock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\DraftGateway as DraftGatewayContract;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;

/**
 * The one implementation of the draft door (design 19.2): it reaches Warden through exactly three methods, `draft`,
 * `previewPayload` and `cancelDraft`. The AST test pins that set; it is how both the in-app agent and MCP stay draft-only.
 */
final class DraftGateway implements DraftGatewayContract
{
    public function __construct(
        private readonly Warden $warden,
        private readonly Clock $clock,
        private readonly ?string $originLabel,
        private readonly ?int $tokenId,
        private readonly string $proposerRef,
    ) {
    }

    /** The gateway for one workspace and one connection: the only place an MCP request gets a Warden. */
    public static function forWorkspace(int $workspaceId, Clock $clock, ?string $originLabel, ?int $tokenId, string $proposerRef): self
    {
        return new self(new Warden($workspaceId, $clock), $clock, $originLabel, $tokenId, $proposerRef);
    }

    public function draft(array $input, DraftOrigin $origin, ?string $ref = null): Draft
    {
        return $this->warden->draft(Warden::previewPayload($input), $this->proposerRef, $origin, $this->originLabel, $this->tokenId, $ref);
    }

    public function preview(array $input): array
    {
        return Warden::previewPayload($input);
    }

    public function cancel(Draft $draft, DraftOrigin $origin, ?string $replacedByRef = null): void
    {
        $this->warden->cancelDraft($draft, $this->proposerRef, "cancel:{$draft->id}", $replacedByRef);
    }
}
