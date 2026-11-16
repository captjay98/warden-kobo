<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use RuntimeException;
use WardenKobo\Clock\Clock;

/** The workspace id and clock of the request in flight, for components that have no constructor to inject them into. */
final class WorkspaceContext
{
    public static function id(): int
    {
        // Livewire update requests over real HTTP do not always re-run the route middleware; the signed-in user's own
        // workspace is the same answer (R16.1), so a component never runs without one.
        $fromUser = auth()->user()?->workspace_id;

        return CurrentWorkspace::id() ?? ($fromUser === null ? null : (int) $fromUser) ?? throw new RuntimeException('No current workspace is set for this request.');
    }

    /** `wk.clock` may be bound by an app or a test; otherwise the current workspace's own clock on real time. */
    public static function clock(): Clock
    {
        if (app()->bound('wk.clock')) {
            return app('wk.clock');
        }

        return Workspace::findOrFail(self::id())->clock();
    }
}
