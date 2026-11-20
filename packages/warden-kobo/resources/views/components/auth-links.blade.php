{{-- Sign in and Sign up in the header for a visitor who is not signed in. Plain links, no state. --}}
@guest
    <nav {{ $attributes->class(['wk-auth-links']) }} aria-label="{{ __('wk::accounts.links.label') }}">
        <a href="{{ route('warden-kobo.member.signin') }}" @if (request()->routeIs('warden-kobo.member.signin')) aria-current="page" @endif>{{ __('wk::accounts.links.sign_in') }}</a>
        <a href="{{ route('warden-kobo.member.signup') }}" @if (request()->routeIs('warden-kobo.member.signup')) aria-current="page" @endif>{{ __('wk::accounts.links.sign_up') }}</a>
    </nav>
@endguest
