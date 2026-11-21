<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('landing.page_title') }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <script src="/js/ir-theme.js"></script>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/hanken-grotesk-latin-400.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/hanken-grotesk-latin-700.woff2" crossorigin>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    <link rel="preload" as="image" href="/images/landing/hero-phone.webp" fetchpriority="high">
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" defer></script>
    <script src="/js/site-menu.js" defer></script>
    <meta property="og:title" content="{{ $title ?? __('landing.page_title') }}">
    <meta property="og:description" content="{{ __('landing.meta_description') }}">
    <meta name="twitter:card" content="summary">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
</head>
<body class="ir-site">
    @include('partials.icons')
    <a class="ir-m-skip" href="#main">{{ __('landing.skip') }}</a>
    @php
        $anchors = ['#agent' => __('landing.nav_agent'), '#flow' => __('landing.nav_flow'), '#screens' => __('landing.nav_screens'), '#checks' => __('landing.nav_checks'), '#heist' => __('landing.nav_rob')];
    @endphp
    {{-- Site header v3 (screens.md H1, H3, H4): logo left, nav centred, actions right with the theme toggle at the far right; below
         900px Sign up, Menu and the toggle. The panel's behaviour is the package's /js/site-menu.js. --}}
    <header class="nav ir-m-bar ir-hd ir-hd--menu" data-ir-topbar>
        <div class="wrap ir-m-wrap ir-hd__row">
            <a class="ir-bar__brand" href="/">
                <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
                <span>InputRun</span>
            </a>
            <nav class="ir-hd__nav" aria-label="{{ __('landing.nav_label') }}">
                @foreach ($anchors as $href => $label)
                    <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ir-hd__actions">
                <a class="ir-hd__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="ir-hd__signup" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <button type="button" class="ir-hd__menu" data-wk-menu-button aria-expanded="false" aria-controls="wk-site-menu" aria-label="{{ __('accounts.nav.menu') }}"><x-wk::icon name="menu" /></button>
                @include('partials.theme-toggle')
            </div>
        </div>
        <div class="ir-hd__panel" id="wk-site-menu" role="dialog" aria-modal="true" aria-label="{{ __('accounts.nav.menu') }}" hidden>
            <div class="ir-hd__panelbar">
                <a class="ir-bar__brand" href="/"><span class="ir-bar__logo"><x-wk::icon name="truck" /></span><span>InputRun</span></a>
                <button type="button" class="ir-hd__close" data-wk-menu-close aria-label="{{ __('accounts.nav.menu_close') }}"><x-wk::icon name="x" /></button>
            </div>
            <nav class="ir-hd__panelnav" aria-label="{{ __('accounts.nav.menu') }}">
                @foreach ($anchors as $href => $label)
                    <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <footer class="closing ir-v-foot ir-pol-foot" id="built">
        <div class="wrap ir-m-wrap ir-pol-foot__in">
            <div class="ir-pol-foot__brand">
                <a class="ir-bar__brand" href="/"><span class="ir-bar__logo"><x-wk::icon name="truck" /></span><span>InputRun</span></a>
                <p class="ir-muted">{{ __('landing.footer.built') }}</p>
            </div>
            <nav class="ir-pol-foot__col" aria-label="{{ __('landing.footer.product') }}">
                <p class="ir-pol-foot__title">{{ __('landing.footer.product') }}</p>
                <ul>
                    @foreach ($anchors as $href => $label)
                        <li><a href="{{ $href }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav class="ir-pol-foot__col" aria-label="{{ __('landing.footer.account') }}">
                <p class="ir-pol-foot__title">{{ __('landing.footer.account') }}</p>
                <ul>
                    <li><a data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a></li>
                    <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                    <li><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                </ul>
            </nav>
            <nav class="ir-pol-foot__col" aria-label="{{ __('landing.footer.label') }}">
                <p class="ir-pol-foot__title">{{ __('landing.footer.about_group') }}</p>
                <ul>
                    <li><a href="{{ url('/about') }}">{{ __('landing.footer.about') }}</a></li>
                    <li><a href="{{ url('/about#money') }}">{{ __('landing.footer.numbers') }}</a></li>
                    <li><a href="{{ url('/about#faq') }}">{{ __('landing.footer.faq') }}</a></li>
                </ul>
            </nav>
        </div>
    </footer>
    <x-wk::sandbox-footer class="ir-footer ir-m-footer">
        {{ config('inputrun.catalog_label') }}: prices and suppliers are made up.
    </x-wk::sandbox-footer>
    <script src="/js/topbar.js" defer></script>
    <script src="/js/wk-motion.js" defer></script>
</body>
</html>
