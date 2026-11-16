<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use RuntimeException;
use WardenKobo\Accounts\MemberSignIn;

/** Member sign-in (R21.8): one message for an unknown phone and a wrong password. */
final class SignIn extends Component
{
    public string $phone = '';

    public string $password = '';

    public function submit(MemberSignIn $signIn): mixed
    {
        $password = $this->password;
        $this->password = '';
        $this->resetErrorBag();
        try {
            $user = $signIn->attempt($this->phone, $password, (string) request()->ip());
        } catch (RuntimeException $e) {
            $this->addError('phone', $e->getMessage());

            return null;
        }
        Auth::login($user);
        session()->regenerate();

        return $this->redirect($user->phone_verified_at === null ? route('warden-kobo.member.verify') : (string) config('warden-kobo.accounts.home', '/'));
    }

    public function render(): View
    {
        return view('wk::livewire.sign-in');
    }
}
