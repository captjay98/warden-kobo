<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Workspace\Engine;

/** D1 and D2: the driver's job card (pickup, drop, fee locked) and "log arrival" at the destination park (R14.4). */
#[Layout('layouts.app')]
final class ArrivalPanel extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public bool $logged = false;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->dealOrFail($engine);
    }

    public function logArrival(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $this->gate()->apply($this->actor(), $deal, EscrowEvent::Arrive, "arrive:{$deal->id}");
            $this->logged = true;
        } catch (IllegalTransitionException) {
            $this->error = 'Arrival can only be logged while the parcel is on its way.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);

        return view('livewire.arrival-panel', [
            'draft' => $draft,
            'parks' => $this->parks(),
            'canAct' => in_array('carrier', $this->rolesOn($draft), true),
            'fee' => PlainWords::legsFor(PayoutPlanner::projectDraft($draft->payload, 'release'), 'carrier')[0] ?? 0,
            'status' => DealStatusQuery::forRef($engine->workspaceId(), $this->ref, 'carrier'),
        ])->title('Job WS-'.$this->ref);
    }
}
