<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Account') · MaiGida</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    @livewireStyles
    <script src="/js/wk-motion.js" defer></script>
    <script src="/js/warm.js" async></script>
</head>
<body class="mg-account-page">
    <header class="mg-head">
        <div class="mg-wrap mg-head__in">
            <a class="mg-brand" href="/">
                <span class="mg-brand__mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg></span>
                <span class="mg-brand__name">MaiGida</span>
            </a>
        </div>
    </header>
    <main id="main" class="mg-account-main wk-judge">
        <section class="mg-account-card" aria-label="@yield('title', 'Account')">
            @yield('content')
        </section>
    </main>
    @livewireScripts
</body>
</html>
