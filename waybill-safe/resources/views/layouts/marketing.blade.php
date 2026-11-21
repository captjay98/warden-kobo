<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('landing.title') }}</title>
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <meta property="og:title" content="{{ $title ?? __('landing.title') }}">
    <meta property="og:description" content="{{ __('landing.meta_description') }}">
    <meta name="twitter:card" content="summary">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <link rel="preload" as="font" type="font/woff2" href="/fonts/barlow-latin-400.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/barlow-latin-700.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/barlow-condensed-latin-700.woff2" crossorigin>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    <link rel="preload" as="image" href="/images/landing/hero-phone.webp" fetchpriority="high">
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" defer></script>
    <script src="/js/site-menu.js" defer></script>
    <script src="/js/wk-motion.js" defer></script>
</head>
<body class="wb-site">
    @include('partials.icons')
    <a class="wb-m-skip" href="#main">{{ __('landing.skip') }}</a>

    @php
        $anchors = ['#how' => __('landing.nav_how'), '#product' => __('landing.nav_product'), '#safety' => __('landing.nav_safety'), '#rob' => __('landing.nav_rob')];
    @endphp
    {{-- Site header v3 (screens.md H1, H3, H4): logo left, nav centred, actions right; below 900px Sign up and Menu. --}}
    <header class="nav wb-m-bar wb-hd wb-hd--menu">
        <div class="wrap wb-m-wrap wb-hd__row">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
            <nav class="wb-hd__nav" aria-label="{{ __('landing.nav_label') }}">
                @foreach ($anchors as $href => $label)
                    <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="wb-hd__actions">
                <a class="wb-hd__signin" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <a class="wb-hd__signup" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <button type="button" class="wb-hd__menu" data-wk-menu-button aria-expanded="false" aria-controls="wk-site-menu" aria-label="{{ __('landing.menu') }}"><x-wk::icon name="menu" /></button>
            </div>
        </div>
        <div class="wb-hd__panel" id="wk-site-menu" role="dialog" aria-modal="true" aria-label="{{ __('landing.menu') }}" hidden>
            <div class="wb-hd__panelbar">
                <a class="wb-bar__brand" href="/"><span class="wb-bar__logo"><x-wk::icon name="truck" /></span><span>WaybillSafe</span></a>
                <button type="button" class="wb-hd__close" data-wk-menu-close aria-label="{{ __('landing.menu_close') }}"><x-wk::icon name="x" /></button>
            </div>
            <nav class="wb-hd__panelnav" aria-label="{{ __('landing.menu') }}">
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

    {{-- The close and the footer are one screen (section 11 and the footer of the copy doc). --}}
    <footer class="closing wb-v3-close" id="start" aria-labelledby="start-title">
        <div class="wrap wb-m-wrap wb-v3-close__in">
            <div class="wb-v3-close__cta">
                <h2 id="start-title" class="wb-v3-h2">{{ __('landing.start.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.start.lede') }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="wb-v3-micro">{{ __('landing.start.micro') }}</p>
            </div>
            <div class="wb-v3-foot">
                <a class="wb-bar__brand wb-v3-foot__brand" href="/"><span class="wb-bar__logo"><x-wk::icon name="truck" /></span><span>WaybillSafe</span></a>
                <nav class="wb-v3-foot__col" aria-label="{{ __('landing.footer.product') }}">
                    <p class="wb-v3-foot__title">{{ __('landing.footer.product') }}</p>
                    <ul>
                        @foreach ($anchors as $href => $label)
                            <li><a href="{{ $href }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                <nav class="wb-v3-foot__col" aria-label="{{ __('landing.footer.account') }}">
                    <p class="wb-v3-foot__title">{{ __('landing.footer.account') }}</p>
                    <ul>
                        <li><a data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a></li>
                        <li><a href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a></li>
                        <li><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></li>
                        <li><a href="{{ route('warden-kobo.judge.login') }}">{{ __('landing.judge_sign_in') }}</a></li>
                    </ul>
                </nav>
                <nav class="wb-v3-foot__col" aria-label="{{ __('landing.footer.about_group') }}">
                    <p class="wb-v3-foot__title">{{ __('landing.footer.about_group') }}</p>
                    <ul>
                        <li><a href="{{ url('/about') }}">{{ __('landing.footer.about') }}</a></li>
                        <li><a href="{{ url('/about#numbers') }}">{{ __('landing.footer.numbers') }}</a></li>
                        <li><a href="{{ url('/about#return-fee') }}">{{ __('landing.footer.return_fee') }}</a></li>
                        <li><a href="{{ url('/about#faq') }}">{{ __('landing.footer.faq') }}</a></li>
                    </ul>
                </nav>
                <p class="wb-v3-legal">{{ __('landing.footer.legal') }}</p>
            </div>
        </div>
    </footer>
</body>
</html>
