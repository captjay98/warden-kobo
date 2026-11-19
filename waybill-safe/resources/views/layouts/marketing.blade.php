<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'WaybillSafe: pay only when the parcel is in your hands' }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
</head>
<body class="wb-site">
    @include('partials.icons')
    <a class="wb-m-skip" href="#main">{{ __('landing.skip') }}</a>

    <div class="wb-m-bar">
        <div class="wb-m-ticker" aria-hidden="true">
            <div class="wb-m-wrap wb-m-ticker__in">
                <span class="wb-m-ticker__serial">{{ __('landing.ticker.serial') }}</span>
                <span class="wb-m-ticker__route">{{ __('landing.ticker.route') }}</span>
                <span class="wb-m-ticker__meta">{{ __('landing.ticker.mode') }}</span>
                <span class="wb-m-ticker__fee">{{ __('landing.ticker.fee') }}</span>
            </div>
        </div>
        <header class="wb-m-wrap wb-m-bar__in">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
            <nav class="wb-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="wb-m-nav__anchor" href="#rule">{{ __('landing.nav_rule') }}</a>
                <a class="wb-m-nav__anchor" href="#how">{{ __('landing.nav_how') }}</a>
                <a class="wb-m-nav__anchor" href="#roles">{{ __('landing.nav_roles') }}</a>
                <a class="wb-m-nav__anchor" href="#fees">{{ __('landing.nav_fees') }}</a>
                <a class="wb-m-nav__anchor" href="#faq">{{ __('landing.nav_faq') }}</a>
                <a class="wb-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="wb-m-nav__signup" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
            </nav>
        </header>
    </div>

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="wb-m-sitefoot">
        <div class="wb-m-wrap wb-m-sitefoot__in">
            <div class="wb-m-sitefoot__brand">
                <p class="wb-bar__brand"><span class="wb-bar__logo"><x-wk::icon name="truck" /></span><span>WaybillSafe</span></p>
                <p>{{ __('landing.meta_description') }}</p>
            </div>
            <nav aria-label="{{ __('landing.footer.product') }}">
                <h2>{{ __('landing.footer.product') }}</h2>
                <ul>
                    <li><a href="#rule">{{ __('landing.nav_rule') }}</a></li>
                    <li><a href="#how">{{ __('landing.nav_how') }}</a></li>
                    <li><a href="#roles">{{ __('landing.nav_roles') }}</a></li>
                    <li><a href="#fees">{{ __('landing.nav_fees') }}</a></li>
                    <li><a href="#risks">{{ __('landing.nav_risks') }}</a></li>
                    <li><a href="#faq">{{ __('landing.nav_faq') }}</a></li>
                </ul>
            </nav>
            <nav aria-label="{{ __('landing.footer.demo') }}">
                <h2>{{ __('landing.footer.demo') }}</h2>
                <ul>
                    <li><a data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a></li>
                    <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                    <li><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                    <li><a href="{{ url('/about') }}">{{ __('landing.footer.about') }}</a></li>
                </ul>
            </nav>
            <div id="built" class="wb-m-sitefoot__built">
                <h2>{{ __('landing.built.title') }}</h2>
                <p>{{ __('landing.built.body') }}</p>
            </div>
        </div>
    </footer>
    <x-wk::sandbox-footer class="wb-footer wb-m-footer" />
</body>
</html>
