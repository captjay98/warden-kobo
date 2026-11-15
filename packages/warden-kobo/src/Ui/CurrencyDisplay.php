<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

/**
 * Session-held "show USD" display toggle read by <x-wk::money>. Display only.
 * The console forces the USD line on with the component's console prop; role
 * screens follow this toggle.
 */
final class CurrencyDisplay
{
    public const SESSION_KEY = 'wk.show_usd';

    public function showsUsd(): bool
    {
        return (bool) session()->get(self::SESSION_KEY, false);
    }

    public function set(bool $on): void
    {
        session()->put(self::SESSION_KEY, $on);
    }

    /** Flips the toggle and returns the new state. */
    public function toggle(): bool
    {
        $this->set(! $this->showsUsd());

        return $this->showsUsd();
    }
}
