<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;
use WardenKobo\Accounts\DuplicatePhoneException;
use WardenKobo\Accounts\InvalidPhoneException;
use WardenKobo\Accounts\MemberSignup;

/** Member sign-up (R21.1). The password is cleared from the component state after every submit. */
final class SignUp extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public function submit(MemberSignup $signup): mixed
    {
        $password = $this->password;
        $this->password = '';
        $this->resetErrorBag();
        try {
            $user = $signup->register($this->name, $this->phone, $password, (string) request()->ip());
        } catch (InvalidPhoneException|DuplicatePhoneException $e) {
            $this->addError('phone', $e->getMessage());

            return null;
        } catch (\RuntimeException $e) {
            $this->addError('phone', $e->getMessage());

            return null;
        } catch (InvalidArgumentException $e) {
            $this->addError(str_contains($e->getMessage(), 'password') ? 'password' : 'name', $e->getMessage());

            return null;
        }
        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('warden-kobo.member.verify'));
    }

    public function render(): View
    {
        return view('wk::livewire.sign-up');
    }
}
