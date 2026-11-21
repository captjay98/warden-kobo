<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Console · WaybillSafe</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="stylesheet" href="/css/wk-motion.css">
    <script src="/js/wk-motion.js" defer></script>
    <script src="/wk/wk-codes.js"></script>
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
</head>
<body class="wb-console-page">
    @include('partials.icons')
    <header class="wb-bar">
        <a class="wb-bar__brand" href="/">
            <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
            <span>WaybillSafe</span>
        </a>
    </header>
    <main id="main" class="wb-console-main">
        {{ $slot ?? '' }}
    </main>
    <x-wk::sandbox-footer class="wb-footer" />
    @livewireScripts
</body>
</html>
