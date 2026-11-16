<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Deals\DealDrafting;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WardenKobo\Accounts\InvalidPhoneException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\InviteRefusedException;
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

    /** A member names one of their accepted drivers by id; a judge in the sandbox has none to choose (R23.9). */
    public string $driver = '';

    public string $driver_phone = '';

    public ?string $notice = null;

    public ?string $link = null;

    public ?string $ref = null;

    public ?string $error = null;

    public function create(DealDrafting $drafting): void
    {
        $this->error = null;
        try {
            $draft = $drafting->draft($this->input(), DraftOrigin::App, null, null, $this->member());
        } catch (InvalidArgumentException|DraftLimitException $e) {
            $this->error = $e->getMessage();

            return;
        }
        $this->link = url('/d/'.$draft->token);
        $this->ref = $draft->ref;
    }

    /** "Add a driver by phone": starts a phone-bound invite; the driver must accept in their inbox before being named (R23.9). */
    public function addDriver(CarrierLinks $links): void
    {
        $this->error = $this->notice = null;
        $member = $this->member();
        abort_if($member === null, 404);
        try {
            $links->invite($member, PhoneNumber::parse($this->driver_phone));
            $this->notice = 'Invite sent. You can make the deal when the driver accepts it in their inbox.';
            $this->driver_phone = '';
        } catch (InvalidPhoneException|InviteRefusedException $e) {
            $this->error = $e->getMessage();
        }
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

        $member = $this->member();

        return view('livewire.create-deal', [
            'plan' => $plan, 'problem' => $problem, 'parks' => config('parks'),
            'isMember' => $member !== null, 'drivers' => $member === null ? [] : app(CarrierLinks::class)->acceptedFor($member->id),
        ]);
    }

    private function member(): ?WkUser
    {
        $user = auth()->user();

        return $user instanceof WkUser && $user->kind === 'member' ? $user : null;
    }

    /** @return array<string, string> */
    private function input(): array
    {
        return array_filter([
            'item' => $this->item, 'price_naira' => $this->price_naira, 'carrier_fee_naira' => $this->carrier_fee_naira,
            'origin' => $this->origin, 'destination' => $this->destination, 'driver' => $this->driver,
        ], fn (string $v): bool => $v !== '');
    }
}
