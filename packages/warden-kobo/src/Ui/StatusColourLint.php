<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

/**
 * Best-effort (design 18.8): a view that uses a status colour token must also carry a status chip or an icon, so state is
 * never shown by colour alone. It cannot see every way a view might misuse colour; the screenshot review and axe are the gate.
 */
final class StatusColourLint
{
    /** @return list<string> */
    public static function violations(string $blade): array
    {
        if (! preg_match('/--wk-(?:ok|warn|danger)(?:-soft)?\b/', $blade)) {
            return [];
        }
        if (str_contains($blade, '<x-wk::status-chip') || str_contains($blade, '<x-wk::icon')) {
            return [];
        }

        return ['status colour token used without a status chip or icon'];
    }
}
