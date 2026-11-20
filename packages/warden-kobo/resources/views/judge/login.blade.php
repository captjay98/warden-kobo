@extends(config('warden-kobo.judge.layout', 'wk::judge.layout'))
@section('title', 'Judge sign-in')
@section('content')
    <div class="wk-account">
        <x-wk::account-head title="Sign in" :lead="__('wk::accounts.lead.judge_sign_in')" />
        <form method="post" action="{{ route('warden-kobo.judge.login.store') }}" class="wk-form" data-wk-wake>
            @csrf
            <div class="wk-field">
                <label for="name">Judge name</label>
                <input id="name" name="name" type="text" autocomplete="username" required value="{{ old('name') }}">
                @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="wk-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="wk-button">Sign in</button>
            <x-wk::wake-note />
        </form>
        <x-wk::account-foot :judges="false" :member="true">
            <p><a class="wk-tap" href="{{ route('warden-kobo.judge.signup') }}">New here? Use the access code</a></p>
        </x-wk::account-foot>
    </div>
@endsection
