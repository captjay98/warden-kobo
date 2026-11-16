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
final class OriginReturn extends Component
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

    public function logReturn(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $engine->escrow()->apply($deal->id, EscrowEvent::ReturnLogged, 'origin', "return:{$deal->id}");
            $this->logged = true;
        } catch (IllegalTransitionException) {
            $this->error = 'Only a rejected parcel on its way back can be logged here.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $park = $this->parks()[$draft->payload['locations']['origin']] ?? ['name' => '', 'short' => ''];

        return view('livewire.origin-return', ['draft' => $draft, 'park' => $park])->title('Return WS-'.$this->ref);
    }
}
