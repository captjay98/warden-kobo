<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Escrow\CodeEntry;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;

/**
 * The apps' one way in (design 1): Warden, Escrow and the code and SMS services for the current workspace, each on that
 * workspace's own clock (Time Machine), with the app's PayoutAccountResolver. Apps never construct the engine themselves.
 */
final class Engine
{
    /** Container key for the real clock the workspace offset is added to; tests bind a FakeClock here. */
    public const BASE_CLOCK = 'wk.base_clock';

    public function workspaceId(): int
    {
        // The middleware sets it per request; a Livewire update or a console call falls back to the signed-in user's own.
        $id = CurrentWorkspace::id() ?? auth()->user()?->workspace_id;

        return $id !== null ? (int) $id : throw new RuntimeException('No current workspace: sign in first.');
    }

    public function clock(): Clock
    {
        $base = app()->bound(self::BASE_CLOCK) ? app(self::BASE_CLOCK) : new SystemClock();

        return Workspace::findOrFail($this->workspaceId())->clock($base);
    }

    public function warden(): Warden
    {
        return new Warden($this->workspaceId(), $this->clock(), null, $this->resolver());
    }

    public function escrow(): Escrow
    {
        return new Escrow($this->workspaceId(), $this->clock(), $this->resolver());
    }

    public function codes(): CodeIssuer
    {
        return new CodeIssuer($this->workspaceId(), $this->clock());
    }

    public function codeEntry(): CodeEntry
    {
        return new CodeEntry($this->workspaceId(), $this->clock(), $this->escrow());
    }

    public function proofs(): \WardenKobo\Escrow\Proofs
    {
        return new \WardenKobo\Escrow\Proofs($this->workspaceId(), $this->clock());
    }

    public function sms(): SimulatedSmsGateway
    {
        return new SimulatedSmsGateway($this->workspaceId(), $this->clock());
    }

    private function resolver(): ?PayoutAccountResolver
    {
        return app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
    }
}
