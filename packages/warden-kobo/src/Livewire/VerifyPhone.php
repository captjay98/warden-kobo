<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\View\View;
use Livewire\Component;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Accounts\VerificationFailedException;
use WardenKobo\Auth\WkUser;

/** The verify screen (R21.7, R21.12): the code is in the member's own simulated inbox. */
final class VerifyPhone extends Component
{
    public string $code = '';

    public bool $sent = false;

    public function verify(PhoneVerification $verification): mixed
    {
        $code = $this->code;
        $this->code = '';
        $this->resetErrorBag();
        try {
            $verification->check($this->member(), $code);
        } catch (VerificationFailedException $e) {
            $this->addError('code', $e->getMessage());

            return null;
        }

        return $this->redirect((string) config('warden-kobo.accounts.home', '/'));
    }

    public function resend(PhoneVerification $verification): void
    {
        $this->resetErrorBag();
        try {
            $verification->issue($this->member());
            $this->sent = true;
        } catch (VerificationFailedException $e) {
            $this->addError('code', $e->getMessage());
        }
    }

    public function render(): View
    {
        return view('wk::livewire.verify-phone');
    }

    private function member(): WkUser
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser, 404);

        return $user;
    }
}
