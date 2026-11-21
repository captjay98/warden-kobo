<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Judge access') · WaybillSafe</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    <script src="/js/wk-motion.js" defer></script>
    <script src="/js/warm.js" async></script>
</head>
<body>
    @include('partials.icons')
    <div class="wb-app">
        @include('partials.topbar')
        <main id="main" class="wb-main wk-judge">
            <div class="wb-solo wk-auth">
                <section class="wb-ticket wb-account" aria-label="Judge access">
                    <div class="wb-ticket__body wb-stack">
                        @yield('content')
                    </div>
                </section>
            </div>
        </main>
        <x-wk::sandbox-footer class="wb-footer" />
    </div>
</body>
</html>
