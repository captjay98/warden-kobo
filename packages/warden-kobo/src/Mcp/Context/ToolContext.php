<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

use WardenKobo\Mcp\DraftGateway;

/** Who is calling and what the tool may use. A read tool's context never carries a DraftGateway. */
final class ToolContext
{
    public function __construct(
        public readonly int $workspaceId,
        public readonly ?int $userId,
        public readonly ?int $tokenId,
        public readonly string $ability,
        public readonly DraftOrigin $origin,
        public readonly string $clientLabel,
        private readonly ?DraftGateway $gateway = null,
        public readonly string $server = '',
    ) {}

    public function gateway(): ?DraftGateway
    {
        return $this->gateway;
    }

    public function withoutGateway(): self
    {
        return new self($this->workspaceId, $this->userId, $this->tokenId, $this->ability, $this->origin, $this->clientLabel, null, $this->server);
    }
}
