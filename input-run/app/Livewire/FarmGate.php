<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Workspace\Engine;

/**
 * B3: the parcel is at the destination park. "Open the carton first", what each code does with the money (from the
 * planner), the auto-release countdown, and the package's CodeReveal, which sends the codes once in a browser event
 * (R19.5). The codes are drawn by Alpine from that event; they are never in this component's state.
 */
#[Layout('layouts.app')]
final class FarmGate extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->requireRole($engine, 'buyer');
        $this->dealOrFail($engine);
    }

    public ?string $disputed = null;

    /** "Something's wrong": the carrier keeps the trip fee, the item is frozen and a person decides (R6.1 row 11). */
    public function dispute(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $this->gate()->apply($this->actor(), $deal, \WardenKobo\Escrow\EscrowEvent::Dispute, "dispute:{$deal->id}");
            $this->disputed = 'A person will decide. The clocks are stopped and the money stays held.';
        } catch (\WardenKobo\Escrow\IllegalTransitionException) {
            $this->disputed = 'A dispute can only be opened while the load waits at the farm gate.';
        } catch (\WardenKobo\Warden\WardenTamperException) {
            $this->disputed = 'A person will decide. The payment was stopped and nothing was paid out.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $deal = $this->dealOrFail($engine);
        $release = PayoutPlanner::projectDraft($draft->payload, 'release');
        $reject = PayoutPlanner::projectDraft($draft->payload, 'reject_returned');

        return view('livewire.farm-gate', [
            'draft' => $draft,
            'deal' => $deal,
            'parks' => $this->parks($draft->payload['locations'] ?? []),
            'ordered' => (int) collect($draft->payload['extras']['lines'] ?? [])->sum('qty'),
            'releaseSeller' => array_sum(PlainWords::legsFor($release, 'seller')),
            'releaseCarrier' => array_sum(PlainWords::legsFor($release, 'carrier')),
            'rejectBuyer' => PlainWords::for($reject, 'buyer', 'reject_returned'),
            'now' => $engine->clock()->now(),
        ])->title('Your load is here');
    }
}
