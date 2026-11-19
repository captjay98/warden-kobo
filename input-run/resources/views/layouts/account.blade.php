<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'InputRun') · InputRun</title>
    <script src="/js/ir-theme.js"></script>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
    <script src="/js/warm.js" async></script>
</head>
<body>
    @include('partials.icons')
    <div class="ir-app">
        @include('partials.topbar')
        <main id="main" class="ir-main">
            <div class="ir-account-grid">
                <section class="ir-card ir-account-card ir-primary" aria-label="@yield('title', 'InputRun')">
                    @yield('content')
                </section>
                @include('partials.product-panel')
            </div>
        </main>
        <x-wk::sandbox-footer class="ir-footer" />
    </div>
    @livewireScripts
</body>
</html>
