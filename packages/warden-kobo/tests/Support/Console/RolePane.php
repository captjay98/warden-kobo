<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support\Console;

use Illuminate\View\View;
use Livewire\Component;

/** A stand-in role screen for the console tests. */
final class RolePane extends Component
{
    public string $ref = '';

    public function render(): View
    {
        return view('wk-test::role-pane', ['ref' => $this->ref]);
    }
}
