<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'WaybillSafe: pay only when the parcel is in your hands' }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <meta property="og:title" content="{{ $title ?? 'WaybillSafe: pay only when the parcel is in your hands' }}">
    <meta property="og:description" content="{{ __('landing.meta_description') }}">
    <meta name="twitter:card" content="summary">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" defer></script>
</head>
<body class="wb-site">
    @include('partials.icons')
    <a class="wb-m-skip" href="#main">{{ __('landing.skip') }}</a>

    <header class="nav wb-m-bar">
        <div class="wrap wb-m-wrap wb-m-bar__in">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
            <nav class="wb-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="wb-m-nav__anchor" href="#how">{{ __('landing.nav_how') }}</a>
                <a class="wb-m-nav__anchor" href="#rob">{{ __('landing.nav_rob') }}</a>
                <a class="wb-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="wb-m-nav__signup" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
            </nav>
        </div>
    </header>

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="closing wb-m-sitefoot" id="built">
        <div class="wrap wb-m-wrap wb-m-sitefoot__in">
            <p class="wb-bar__brand"><span class="wb-bar__logo"><x-wk::icon name="truck" /></span><span>WaybillSafe</span></p>
            <nav aria-label="{{ __('landing.footer.label') }}">
                <ul>
                    <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                    <li><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                    <li><a href="{{ url('/about') }}">{{ __('landing.footer.about') }}</a></li>
                </ul>
            </nav>
            <p>{{ __('landing.footer.built') }}</p>
        </div>
    </footer>
    <x-wk::sandbox-footer class="wb-footer wb-m-footer" />
</body>
</html>
