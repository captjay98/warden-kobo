<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>MaiGida — shared rent check</title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
</head>
<body class="mg-page mg-page--guest">

{{-- /l/{token} (MG-R12.1, design §5): the fast server-rendered guest preview a WhatsApp
     invite opens. A guest reads the shared check in plain words and goes on into the app.
     No session, no secrets — the amounts are Naira display strings only. --}}
<main id="main" class="mg-guest">
    <div class="mg-wrap mg-guest__in">
        <p class="mg-kicker">MaiGida · Shared rent check</p>

        @if ($check !== null)
            <h1 class="mg-h1 mg-h1--guest">{{ $check['state_name'] }} fee check</h1>

            @if ($check['verdict'] === 'clean')
                <p class="mg-guest__verdict mg-guest__verdict--ok">This quote checks out — no illegal fees found against {{ $check['state_name'] }}'s rules.</p>
            @else
                <p class="mg-guest__verdict mg-guest__verdict--stop">Problems found with this quote against {{ $check['state_name'] }}'s rules:</p>
                <ul class="mg-guest__list">
                    @foreach ($check['violations'] as $violation)
                        <li>{{ $violation }}</li>
                    @endforeach
                </ul>
                @if ($check['blocked_fees_display'] !== '₦0')
                    <p class="mg-guest__blocked">Fees to refuse: <strong>{{ $check['blocked_fees_display'] }}</strong>.</p>
                @endif
            @endif

            <p class="mg-guest__note">MaiGida holds the annual rent in escrow until the flat is marked keys ready — the landlord sees it held, and the money moves only when the tenancy starts.</p>
        @elseif ($deed !== null)
            <h1 class="mg-h1 mg-h1--guest">{{ $deed['title'] }}</h1>
            <p class="mg-guest__verdict mg-guest__verdict--ok">Open deed {{ $deed['ref'] }}{{ $deed['open'] ? '' : ' (withdrawn)' }}. All in, the tenant pays <strong>{{ $deed['total_display'] }}</strong>.</p>
            <p class="mg-guest__note">Deed fingerprint <span class="mg-mono">{{ $deed['fingerprint'] }}</span>. The tenant reads the exact deed, approves it in the app and the rent is held until the keys are ready. No one can change it after that without a new deed.</p>
        @else
            <h1 class="mg-h1 mg-h1--guest">You've been invited to MaiGida</h1>
            <p class="mg-lede">Check any rent quote against your state's own rules before you pay — then lock the flat in MaiGida, where the rent is held in escrow until the keys are ready.</p>
        @endif

        <p class="mg-guest__cta"><a class="mg-btn mg-btn--big" data-warm href="/app/">Open MaiGida</a></p>
        <p class="mg-micro">Sandbox preview · no real money moves. Live custody runs through a CBN-licensed bank/trustee FBO partner.</p>
        <p class="mg-micro"><a href="/">What is MaiGida?</a> · <a href="{{ url('/about') }}">The verified laws</a></p>
    </div>
</main>
</body>
</html>
