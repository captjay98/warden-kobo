<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WaybillSafe') · WaybillSafe</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
    <script src="/js/warm.js" async></script>
</head>
<body>
    @include('partials.icons')
    <div class="wb-app">
        @include('partials.topbar')
        <main id="main" class="wb-main">
            @php($asideKind = match (true) { request()->routeIs('warden-kobo.member.verify') => 'codes', request()->routeIs('warden-kobo.member.profile') => 'profile', request()->routeIs('warden-kobo.member.signin') => 'signin', default => 'signup' })
            <div class="wb-split wb-split--account">
                <section class="wb-ticket wb-account" aria-label="@yield('title', 'WaybillSafe')">
                    <div class="wb-ticket__body wb-stack">
                        @yield('content')
                    </div>
                </section>
                <aside class="wb-split__aside" aria-hidden="true">
                    @include('partials.account-aside', ['kind' => $asideKind])
                </aside>
            </div>
        </main>
        <x-wk::sandbox-footer class="wb-footer" />
    </div>
    @livewireScripts
</body>
</html>
