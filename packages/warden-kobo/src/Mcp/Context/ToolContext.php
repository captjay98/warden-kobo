<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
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

    /**
     * The context of an app's own agent (design 19.9): same strict input, same gateway, same audit row, with origin
     * `app_agent`. The server name is empty because no MCP server is involved.
     */
    public static function forApp(int $workspaceId, ?int $userId, string $label = 'Buying agent'): self
    {
        $offset = (int) (DB::table('workspaces')->where('id', $workspaceId)->value('clock_offset_seconds') ?? 0);
        $gateway = \WardenKobo\Mcp\Gateway\DraftGateway::forWorkspace($workspaceId, new WorkspaceClock(new SystemClock(), $offset), $label, null, "agent:ws{$workspaceId}");

        return new self($workspaceId, $userId, null, 'app', DraftOrigin::AppAgent, $label, $gateway, 'app');
    }

    /**
     * The signed-in member this call acts for, or null in a judge's sandbox where the whole workspace is the judge's own.
     * Every query that reads drafts or deals takes it, so a member's token sees only that member's own (R29.2).
     */
    public function member(): ?WkUser
    {
        if ($this->userId === null) {
            return null;
        }
        $user = WkUser::query()->find($this->userId);

        return $user !== null && $user->kind === 'member' ? $user : null;
    }

    public function gateway(): ?DraftGateway
    {
        return $this->gateway;
    }

    public function withoutGateway(): self
    {
        return new self($this->workspaceId, $this->userId, $this->tokenId, $this->ability, $this->origin, $this->clientLabel, null, $this->server);
    }
}
