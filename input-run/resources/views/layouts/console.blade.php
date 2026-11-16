<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Console · InputRun</title>
    <script src="/js/ir-theme.js"></script>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/wk/wk-codes.js"></script>
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
</head>
<body class="ir-console-page">
    @include('partials.icons')
    <header class="ir-bar">
        <a class="ir-bar__brand" href="/">
            <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
            <span>InputRun</span>
        </a>
        <div class="ir-bar__tools">
            <a class="ir-bar__link" href="{{ config('app.other_app_url', '#') }}">WaybillSafe</a>
            @include('partials.theme-toggle')
        </div>
    </header>
    <main id="main" class="ir-console-main">
        {{ $slot ?? '' }}
    </main>
    <x-wk::sandbox-footer class="ir-footer"><p>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</p></x-wk::sandbox-footer>
    @livewireScripts
</body>
</html>
