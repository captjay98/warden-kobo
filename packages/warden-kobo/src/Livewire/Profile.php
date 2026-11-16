<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;

/** The member's profile with the one sandbox payout account (R21.10). The full number is never kept in component state. */
final class Profile extends Component
{
    public string $bank = '';

    public string $number = '';

    public bool $saved = false;

    public function save(PayoutAccountStore $store): void
    {
        $number = $this->number;
        $this->number = '';
        $this->saved = false;
        $this->resetErrorBag();
        try {
            $store->save($this->member(), $this->bank, $number);
            $this->saved = true;
        } catch (InvalidArgumentException $e) {
            $this->addError(str_contains($e->getMessage(), 'bank') ? 'bank' : 'number', $e->getMessage());
        }
    }

    public function render(PayoutAccountStore $store): View
    {
        return view('wk::livewire.profile', ['masked' => $store->maskedLabel($this->member()->id)]);
    }

    private function member(): WkUser
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser, 404);

        return $user;
    }
}
