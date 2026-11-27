<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Console · MaiGida</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    <script src="/js/wk-motion.js" defer></script>
    <script src="/wk/wk-codes.js"></script>
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
</head>
<body class="mg-console-page">
    <header class="mg-head mg-head--console">
        <div class="mg-wrap mg-head__in">
            <a class="mg-brand" href="/">
                <span class="mg-brand__mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg></span>
                <span class="mg-brand__name">MaiGida · Judge Console</span>
            </a>
        </div>
    </header>
    <main id="main" class="mg-console-main">
        {{ $slot ?? '' }}
    </main>
    @livewireScripts
</body>
</html>
