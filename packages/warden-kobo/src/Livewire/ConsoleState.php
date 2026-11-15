<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * The console's polling component (design 18.6, 12). After each refresh it dispatches `deal-state-changed` only when the
 * deal's state differs from the one it rendered last time; the `wkCodes` store listens to clear the codes.
 */
final class ConsoleState extends Component
{
    public int $dealId;

    public ?string $lastState = null;

    public function mount(int $dealId): void
    {
        $this->dealId = $dealId;
        $this->refresh();
    }

    public function refresh(): void
    {
        $state = DB::table('escrow_deals')->where('id', $this->dealId)->where('workspace_id', WorkspaceContext::id())->value('state');
        if ($state !== null && $state !== $this->lastState) {
            $this->lastState = (string) $state;
            $this->dispatch('deal-state-changed', dealId: $this->dealId, state: (string) $state);
        }
    }

    public function render(): View
    {
        return view('wk::livewire.console-state');
    }
}
