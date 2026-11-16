<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Judge access') · InputRun</title>
    <script src="/js/ir-theme.js"></script>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    @include('partials.icons')
    <div class="ir-app">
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
        <main id="main" class="ir-main wk-judge">
            <section class="ir-card" aria-label="Judge access">
                @yield('content')
            </section>
        </main>
        <x-wk::sandbox-footer class="ir-footer" />
    </div>
</body>
</html>
