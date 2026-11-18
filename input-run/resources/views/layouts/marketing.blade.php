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
    <header class="ir-m-bar" data-ir-topbar>
        <div class="ir-m-wrap ir-m-bar__in">
            <a class="ir-bar__brand" href="/">
                <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
                <span>InputRun</span>
            </a>
            <nav class="ir-m-nav" aria-label="{{ __('landing.nav_label') }}">
                <a class="ir-m-nav__anchor" href="#flow">{{ __('landing.nav_flow') }}</a>
                <a class="ir-m-nav__anchor" href="#drafts-only">{{ __('landing.nav_rule') }}</a>
                <a class="ir-m-nav__anchor" href="#own-ai">{{ __('landing.nav_ai') }}</a>
                <a class="ir-m-nav__anchor" href="#people">{{ __('landing.nav_people') }}</a>
                <a class="ir-m-nav__anchor" href="#questions">{{ __('landing.nav_faq') }}</a>
                <a class="ir-m-nav__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="ir-m-nav__signup" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                @include('partials.theme-toggle')
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <section class="ir-m-sitemap" aria-label="{{ __('landing.footer.label') }}">
        <div class="ir-m-wrap ir-m-sitemap__in">
            <div class="ir-m-sitemap__brand">
                <a class="ir-bar__brand" href="/"><span class="ir-bar__logo"><x-wk::icon name="truck" /></span><span>InputRun</span></a>
                <p class="ir-muted">{{ __('landing.kicker') }}</p>
            </div>
            <nav aria-label="{{ __('landing.footer.product') }}">
                <h2 class="ir-label">{{ __('landing.footer.product') }}</h2>
                <ul>
                    <li><a href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a></li>
                    <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                    <li><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                </ul>
            </nav>
            <nav aria-label="{{ __('landing.footer.learn') }}">
                <h2 class="ir-label">{{ __('landing.footer.learn') }}</h2>
                <ul>
                    <li><a href="#flow">{{ __('landing.footer.links.flow') }}</a></li>
                    <li><a href="#own-ai">{{ __('landing.footer.links.ai') }}</a></li>
                    <li><a href="#questions">{{ __('landing.footer.links.faq') }}</a></li>
                    <li><a href="{{ url('/about') }}">{{ __('landing.footer.links.about') }}</a></li>
                </ul>
            </nav>
        </div>
    </section>
    <x-wk::sandbox-footer class="ir-footer ir-m-footer">
        {{ config('inputrun.catalog_label') }}: prices and suppliers are made up.
    </x-wk::sandbox-footer>
    <script>
        (function () {
            var bar = document.querySelector('[data-ir-topbar]');
            if (!bar) return;
            var onScroll = function () {
                bar.setAttribute('data-scrolled', window.scrollY > 12 ? 'true' : 'false');
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        })();
    </script>
</body>
</html>
