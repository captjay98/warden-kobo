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
use WardenKobo\Workspace\Engine;

/** O1: the origin motor park logs a rejected parcel back, which starts the vendor's 48h to collect or contest. */
#[Layout('layouts.app')]
final class DepotReturn extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public bool $logged = false;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        // Only the party that may log the return sees this screen; any other party is refused here, never at the button (tour B2).
        $this->authorizeEvent($this->dealOrFail($engine), EscrowEvent::ReturnLogged);
    }

    public function logReturn(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $this->gate()->apply($this->actor(), $deal, EscrowEvent::ReturnLogged, "return:{$deal->id}");
            $this->logged = true;
        } catch (IllegalTransitionException) {
            $this->error = 'Only a rejected load on its way back can be logged here.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $park = $this->parks($draft->payload['locations'] ?? [])[$draft->payload['locations']['origin']] ?? ['name' => '', 'short' => ''];

        return view('livewire.depot-return', ['draft' => $draft, 'park' => $park, 'windows' => $this->windows($this->dealOrFail($engine))])->title('Return IR-'.$this->ref);
    }
}
