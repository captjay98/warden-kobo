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
final class ParcelArrived extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->dealOrFail($engine);
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $deal = $this->dealOrFail($engine);
        $release = PayoutPlanner::projectDraft($draft->payload, 'release');
        $reject = PayoutPlanner::projectDraft($draft->payload, 'reject_returned');

        return view('livewire.parcel-arrived', [
            'draft' => $draft,
            'deal' => $deal,
            'parks' => $this->parks(),
            'releaseSeller' => array_sum(PlainWords::legsFor($release, 'seller')),
            'releaseCarrier' => array_sum(PlainWords::legsFor($release, 'carrier')),
            'rejectBuyer' => PlainWords::for($reject, 'buyer', 'reject_returned'),
            'now' => $engine->clock()->now(),
        ])->title('Your parcel is here');
    }
}
