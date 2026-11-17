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
</head>
<body class="ir-site">
    @include('partials.icons')
    <a class="ir-m-skip" href="#main">{{ __('landing.skip') }}</a>
    <header class="ir-m-bar">
        <div class="ir-m-wrap ir-m-bar__in">
            <a class="ir-bar__brand" href="/">
                <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
                <span>InputRun</span>
            </a>
            <nav class="ir-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="ir-m-nav__anchor" href="#how">{{ __('landing.nav_how') }}</a>
                <a class="ir-m-nav__anchor" href="#built">{{ __('landing.nav_built') }}</a>
                <a href="{{ config('app.other_app_url', '#') }}">WaybillSafe</a>
                <a class="ir-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                @include('partials.theme-toggle')
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <x-wk::sandbox-footer class="ir-footer ir-m-footer">
        {{ config('inputrun.catalog_label') }}: prices and suppliers are made up.
    </x-wk::sandbox-footer>
</body>
</html>
