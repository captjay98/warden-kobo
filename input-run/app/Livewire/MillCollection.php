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
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

/** V5: the rejected parcel is back. The vendor confirms collection (the refund and return fee pay out) or contests it. */
#[Layout('layouts.app')]
final class MillCollection extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public ?string $done = null;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->dealOrFail($engine);
    }

    public function confirm(Engine $engine): void
    {
        $this->act($engine, EscrowEvent::SellerConfirm, 'Collected');
    }

    public function contest(Engine $engine): void
    {
        $this->act($engine, EscrowEvent::SellerContest, 'Contested');
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $plan = PayoutPlanner::projectDraft($draft->payload, 'reject_returned');

        return view('livewire.mill-collection', [
            'draft' => $draft,
            'park' => $this->parks($draft->payload['locations'] ?? [])[$draft->payload['locations']['origin']] ?? ['name' => ''],
            'mine' => PlainWords::forOrNothing($plan, 'seller', 'reject_returned'),
            'buyer' => PlainWords::legsFor($plan, 'buyer')[0] ?? 0,
        ])->title('Collect IR-'.$this->ref);
    }

    private function act(Engine $engine, EscrowEvent $event, string $label): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $this->gate()->apply($this->actor(), $deal, $event, "{$event->value}:{$deal->id}");
            $this->done = $label;
        } catch (IllegalTransitionException) {
            $this->error = 'This can only be done while the load waits at the depot.';
        } catch (WardenTamperException) {
            $this->error = 'The payment was stopped and a person will review it. Nothing was paid out.';
        }
    }
}
