<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'InputRun' }}</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/wk/wk-codes.js"></script>
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
</head>
<body>
    @include('partials.icons')
    <div class="ir-app">
        <header class="ir-bar">
            <a class="ir-bar__brand" href="/">
                <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
                <span>InputRun</span>
            </a>
            <a class="ir-bar__link" href="{{ config('app.other_app_url', '#') }}">WaybillSafe</a>
        </header>
        <main id="main" class="ir-main">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
        <x-wk::sandbox-footer class="ir-footer">
            <p>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</p>
        </x-wk::sandbox-footer>
    </div>
    @livewireScripts
</body>
</html>
