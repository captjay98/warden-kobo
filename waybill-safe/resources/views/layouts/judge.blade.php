<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Judge access') · WaybillSafe</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
</head>
<body>
    @include('partials.icons')
    <div class="wb-app">
        <header class="wb-bar">
            <a class="wb-bar__brand" href="/">
                <span class="wb-bar__logo"><x-wk::icon name="truck" /></span>
                <span>WaybillSafe</span>
            </a>
        </header>
        <main id="main" class="wb-main wk-judge">
            <div class="wb-split wb-split--account">
                <section class="wb-ticket" aria-label="Judge access">
                    <div class="wb-ticket__head"><span class="wb-ticket__title">Judge access</span></div>
                    <div class="wb-ticket__body wb-stack">
                        @yield('content')
                    </div>
                </section>
                <aside class="wb-split__aside" aria-hidden="true">
                    @include('partials.account-aside', ['kind' => 'judge'])
                </aside>
            </div>
        </main>
        <x-wk::sandbox-footer class="wb-footer" />
    </div>
</body>
</html>
