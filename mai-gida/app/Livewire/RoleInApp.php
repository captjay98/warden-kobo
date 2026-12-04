<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The judge console's role pane in MaiGida. MaiGida's role screens are the Flutter app at /app/, not Livewire panes, so
 * each role tab names the hold it is looking at and sends the judge to the app for that role's actions (MG-R12.1).
 */
final class RoleInApp extends Component
{
    #[Locked]
    public string $ref = '';

    public function render(): string
    {
        return <<<'BLADE'
            <div class="wk-console__pane-body">
                <p>This role's screens are in the MaiGida app. The sample hold here is <span class="wk-mono">{{ $ref }}</span>: its state, inspector and ledger tape are beside this pane, and Break It and the Ops panel work on it from here.</p>
                <p><a href="/app/#/auth/sign-up">Open the MaiGida app</a> to sign up as a tenant, landlord or agent and run a letting end to end.</p>
            </div>
            BLADE;
    }
}
