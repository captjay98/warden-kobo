<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'WaybillSafe: pay only when the parcel is in your hands' }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="wb-site">
    @include('partials.icons')
    <a class="wb-m-skip" href="#main">{{ __('landing.skip') }}</a>
    <header class="wb-m-bar">
        <div class="wb-m-wrap wb-m-bar__in">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
            <nav class="wb-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="wb-m-nav__anchor" href="#how">{{ __('landing.nav_how') }}</a>
                <a class="wb-m-nav__anchor" href="#built">{{ __('landing.nav_built') }}</a>
                <a href="{{ config('app.other_app_url', '#') }}">InputRun</a>
                <a class="wb-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <x-wk::sandbox-footer class="wb-footer wb-m-footer" />
</body>
</html>
