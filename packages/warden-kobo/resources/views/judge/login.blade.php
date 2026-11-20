@extends(config('warden-kobo.judge.layout', 'wk::judge.layout'))
@section('title', 'Judge sign-in')
@section('content')
    <h1>Sign in</h1>
    <form method="post" action="{{ route('warden-kobo.judge.login.store') }}" class="wk-form" data-wk-wake>
        @csrf
        <label for="name">Judge name</label>
        <input id="name" name="name" type="text" autocomplete="username" required value="{{ old('name') }}">
        @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <button type="submit" class="wk-button">Sign in</button>
        <x-wk::wake-note />
    </form>
    <p><a href="{{ route('warden-kobo.judge.signup') }}">New here? Use the access code</a></p>
@endsection
