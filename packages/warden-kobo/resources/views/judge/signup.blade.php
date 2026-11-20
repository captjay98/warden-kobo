@extends(config('warden-kobo.judge.layout', 'wk::judge.layout'))
@section('title', 'Judge sign-up')
@section('content')
    <div class="wk-account">
        <x-wk::account-head title="Judge access" :lead="__('wk::accounts.lead.judge_sign_up')" />
        @if (is_array($guide = trans('judge.start.steps')))
            <details class="wk-judge__guide">
                <summary><h2>{{ trans('judge.start.title') }}</h2></summary>
                <ol class="wk-judge__guide-list">
                    @foreach ($guide as $step)
                        <li class="wk-judge__guide-step">{{ $step }}</li>
                    @endforeach
                </ol>
            </details>
        @endif
        <form method="post" action="{{ route('warden-kobo.judge.signup.store') }}" class="wk-form" data-wk-wake>
            @csrf
            <div class="wk-field">
                <label for="access_code">Access code</label>
                <input id="access_code" name="access_code" type="text" autocomplete="off" required value="{{ old('access_code') }}">
                @error('access_code') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="wk-field">
                <label for="name">Judge name</label>
                <input id="name" name="name" type="text" autocomplete="username" required minlength="2" maxlength="40" value="{{ old('name') }}">
                @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="wk-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
                @error('password') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="wk-button">Enter the sandbox</button>
            <x-wk::wake-note />
        </form>
        <x-wk::account-foot :judges="false" :member="true">
            <p><a class="wk-tap" href="{{ route('warden-kobo.judge.login') }}">Already signed up? Sign in</a></p>
        </x-wk::account-foot>
    </div>
@endsection
