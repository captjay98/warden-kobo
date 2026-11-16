<?php

declare(strict_types=1);

namespace WardenKobo\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use WardenKobo\Workspace\AccessClosedException;
use WardenKobo\Workspace\AccountCapReachedException;
use WardenKobo\Workspace\InvalidAccessCodeException;
use WardenKobo\Workspace\InvalidCredentialsException;
use WardenKobo\Workspace\JudgeAccount;
use WardenKobo\Workspace\JudgeNameTakenException;
use WardenKobo\Workspace\JudgeSignup;
use WardenKobo\Workspace\TooManyAttemptsException;

/** Screen S1: judge sign-up and sign-in (R16.9). Name and password only; no email is asked for or sent. */
final class JudgeAuthController
{
    public function signupForm(): View
    {
        return view('wk::judge.signup');
    }

    public function loginForm(): View
    {
        return view('wk::judge.login');
    }

    public function signup(Request $request, JudgeSignup $signup): RedirectResponse
    {
        $input = $request->validate(['access_code' => ['required', 'string'], 'name' => ['required', 'string'], 'password' => ['required', 'string']]);

        try {
            $account = $signup->signUp($input['access_code'], $input['name'], $input['password'], (string) $request->ip());
        } catch (InvalidAccessCodeException $e) {
            return $this->back($request, 'access_code', $e);
        } catch (AccessClosedException|AccountCapReachedException|TooManyAttemptsException $e) {
            return $this->back($request, 'access_code', $e);
        } catch (JudgeNameTakenException|InvalidArgumentException $e) {
            return $this->back($request, 'name', $e);
        }

        return $this->signIn($request, $account);
    }

    public function login(Request $request, JudgeSignup $signup): RedirectResponse
    {
        $input = $request->validate(['name' => ['required', 'string'], 'password' => ['required', 'string']]);

        try {
            $account = $signup->authenticate($input['name'], $input['password'], (string) $request->ip());
        } catch (InvalidCredentialsException|TooManyAttemptsException $e) {
            return $this->back($request, 'name', $e);
        }

        return $this->signIn($request, $account);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('warden-kobo.judge.login');
    }

    private function signIn(Request $request, JudgeAccount $account): RedirectResponse
    {
        Auth::loginUsingId($account->userId);
        $request->session()->regenerate();

        // A judge sent here from an approval link goes back to it (R20.25); otherwise to the console.
        return redirect()->intended((string) config('warden-kobo.judge.home', '/'));
    }

    private function back(Request $request, string $field, RuntimeException|InvalidArgumentException $e): RedirectResponse
    {
        return back()->withErrors([$field => $e->getMessage()])->withInput($request->except('password'));
    }
}
