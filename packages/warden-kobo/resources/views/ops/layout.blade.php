<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Operations') - {{ $profile->appLabel }}</title>
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="{{ route('warden-kobo.ops.assets.css') }}">
</head>
<body class="wk-ops wk-ops--{{ $profile->accent === 'accent' ? 'accent' : 'brand' }}">
    <header class="wk-ops__bar">
        <strong class="wk-ops__title">{{ $profile->appLabel }} operations</strong>
        <nav class="wk-ops__nav" aria-label="Operations sections">
            <a href="{{ route('warden-kobo.ops.overview') }}" @if ($active === 'overview') aria-current="page" @endif>Overview</a>
            <a href="{{ route('warden-kobo.ops.escrows') }}" @if ($active === 'escrows') aria-current="page" @endif>{{ $profile->entityPlural }}</a>
            @foreach ($registry->modules() as $module)
                @if (! $module->requiresAdmin() || $ops->canAdminister)
                    <a href="{{ route('warden-kobo.ops.module', $module->key()) }}" @if ($active === 'm:'.$module->key()) aria-current="page" @endif>{{ $module->label() }}</a>
                @endif
            @endforeach
        </nav>
        @if ($profile->homeUrl)
            <a class="wk-ops__home" href="{{ $profile->homeUrl }}">Back to the app</a>
        @endif
    </header>
    <main id="main" class="wk-ops__main">
        @if (session('ops_notice'))
            <p class="wk-ops__notice" role="status">{{ session('ops_notice') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
