<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

/** The workspace of the request in flight. Set by the app's middleware; WorkspaceScope reads it and fails closed when unset. */
final class CurrentWorkspace
{
    private static ?int $id = null;

    public static function set(int $id): void
    {
        self::$id = $id;
    }

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function clear(): void
    {
        self::$id = null;
    }
}
