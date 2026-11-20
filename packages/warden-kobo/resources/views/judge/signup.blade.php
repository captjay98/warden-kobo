@extends(config('warden-kobo.judge.layout', 'wk::judge.layout'))
@section('title', 'Judge sign-up')
@section('content')
    <h1>Judge access</h1>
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
    <p>Enter the access code from the testing instructions, choose a judge name and a password. No email is needed.</p>
    <form method="post" action="{{ route('warden-kobo.judge.signup.store') }}" class="wk-form" data-wk-wake>
        @csrf
        <label for="access_code">Access code</label>
        <input id="access_code" name="access_code" type="text" autocomplete="off" required value="{{ old('access_code') }}">
        @error('access_code') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="name">Judge name</label>
        <input id="name" name="name" type="text" autocomplete="username" required minlength="2" maxlength="40" value="{{ old('name') }}">
        @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        @error('password') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <button type="submit" class="wk-button">Enter the sandbox</button>
        <x-wk::wake-note />
    </form>
    <p><a href="{{ route('warden-kobo.judge.login') }}">Already signed up? Sign in</a></p>
@endsection
