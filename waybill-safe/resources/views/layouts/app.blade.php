<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'WaybillSafe' }}</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/wk/wk-codes.js"></script>
    <script src="/wk/wk-token.js"></script>
    @livewireStyles
</head>
<body>
    @include('partials.icons')
    <div class="wb-app">
        <header class="wb-bar">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
            <a class="wb-bar__link" href="{{ config('app.other_app_url', '#') }}">InputRun</a>
        </header>
        <main id="main" class="wb-main">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
        <x-wk::sandbox-footer class="wb-footer" />
    </div>
    @livewireScripts
</body>
</html>
