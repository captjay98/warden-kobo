<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Deals\DealDrafting;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\DraftLimitException;

/** V1 and V2: the vendor's deal form with the live breakdown, then the link to share in WhatsApp (R14.1). */
#[Layout('layouts.app')]
#[Title('New deal')]
final class CreateDeal extends Component
{
    public string $item = '';

    public string $price_naira = '';

    public string $carrier_fee_naira = '';

    public string $origin = 'jibowu';

    public string $destination = 'kawo';

    public ?string $link = null;

    public ?string $ref = null;

    public ?string $error = null;

    public function create(DealDrafting $drafting): void
    {
        $this->error = null;
        try {
            $draft = $drafting->draft($this->input(), DraftOrigin::App);
        } catch (InvalidArgumentException|DraftLimitException $e) {
            $this->error = $e->getMessage();

            return;
        }
        $this->link = url('/d/'.$draft->token);
        $this->ref = $draft->ref;
    }

    public function render(DealDrafting $drafting): View
    {
        $quote = null;
        $plan = null;
        $problem = null;
        if ($this->price_naira !== '' && $this->carrier_fee_naira !== '') {
            try {
                $quote = $drafting->quote($this->input() + ['item' => $this->item === '' ? 'item' : $this->item]);
                $plan = PayoutPlanner::projectDraft($quote['payload'], 'release');
            } catch (InvalidArgumentException $e) {
                $problem = $e->getMessage();
            }
        }

        return view('livewire.create-deal', ['plan' => $plan, 'problem' => $problem, 'parks' => config('parks')]);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        return array_filter([
            'item' => $this->item, 'price_naira' => $this->price_naira, 'carrier_fee_naira' => $this->carrier_fee_naira,
            'origin' => $this->origin, 'destination' => $this->destination,
        ], fn (string $v): bool => $v !== '');
    }
}
