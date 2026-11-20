<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'InputRun: buy feed with an AI that cannot pay' }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <script src="/js/ir-theme.js"></script>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" defer></script>
    <meta property="og:title" content="{{ $title ?? 'InputRun: buy feed with an AI that cannot pay' }}">
    <meta property="og:description" content="{{ __('landing.meta_description') }}">
    <meta name="twitter:card" content="summary">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
</head>
<body class="ir-site">
    @include('partials.icons')
    <a class="ir-m-skip" href="#main">{{ __('landing.skip') }}</a>
    <header class="nav ir-m-bar" data-ir-topbar>
        <div class="wrap ir-m-wrap ir-m-bar__in">
            <a class="ir-bar__brand" href="/">
                <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
                <span>InputRun</span>
            </a>
            <nav class="ir-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="ir-m-nav__anchor" href="#flow">{{ __('landing.nav_flow') }}</a>
                <a class="ir-m-nav__anchor" href="#heist">{{ __('landing.nav_rob') }}</a>
                <a class="ir-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="ir-m-nav__signup" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                @include('partials.theme-toggle')
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <footer class="closing ir-v-foot" id="built">
        <div class="wrap ir-m-wrap ir-v-foot__in">
            <a class="ir-bar__brand" href="/"><span class="ir-bar__logo"><x-wk::icon name="truck" /></span><span>InputRun</span></a>
            <nav aria-label="{{ __('landing.footer.label') }}">
                <ul>
                    <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                    <li><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                    <li><a href="{{ url('/about') }}">{{ __('landing.footer.about') }}</a></li>
                </ul>
            </nav>
            <p class="ir-muted">{{ __('landing.footer.built') }}</p>
        </div>
    </footer>
    <x-wk::sandbox-footer class="ir-footer ir-m-footer">
        {{ config('inputrun.catalog_label') }}: prices and suppliers are made up.
    </x-wk::sandbox-footer>
    <script src="/js/topbar.js" defer></script>
</body>
</html>
