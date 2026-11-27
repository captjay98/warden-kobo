<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('landing.title') }}</title>
    <meta name="description" content="{{ __('landing.description') }}">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script>document.documentElement.classList.add('js')</script>
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" async></script>
    <script src="/js/landing.js" defer></script>
</head>
<body class="mg-page">

{{-- MaiGida landing (MG-R12.1, EDGE-R1): one static page for everyone: no session, no cookie, no database
     work, cached at the edge. Ported from the approved "taste" mock and refined to the app's own Tubali look
     (red header band, lattice, chips, cards, Besley / Hanken Grotesk / IBM Plex Mono). Copy: lang/en/landing.php.
     The phone frames hold real Flutter screenshots (sandbox data) from public/img/landing-*.png. --}}
@php($t = trans('landing'))
<header class="mg-head">
    <div class="mg-wrap mg-head__in">
        <a class="mg-brand" href="/">
            <span class="mg-brand__mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg></span>
            <span class="mg-brand__name">MaiGida</span>
        </a>
        <nav class="mg-head__nav" aria-label="Main">
            <a class="mg-head__anchor" href="#roles">{{ $t['nav']['roles'] }}</a>
            <a class="mg-head__anchor" href="#rules">{{ $t['nav']['rules'] }}</a>
            <a class="mg-head__anchor" href="#heist">{{ $t['nav']['heist'] }}</a>
            <a href="{{ url('/about') }}">{{ $t['nav']['about'] }}</a>
            <a class="mg-btn" data-warm href="{{ route('warden-kobo.member.signup') }}"><span class="mg-head__full">{{ $t['nav']['signup'] }}</span><span class="mg-head__short">{{ $t['nav']['signup_short'] }}</span></a>
        </nav>
    </div>
    <div class="mg-lattice" aria-hidden="true"></div>
</header>

<main id="main">

    {{-- 1. Hero: the promise and the app itself in a phone. --}}
    <section class="mg-hero" aria-labelledby="mg-hero-title">
        <div class="mg-wrap mg-hero__in">
            <div class="mg-hero__copy">
                <p class="mg-kicker">{{ $t['hero']['kicker'] }}</p>
                <h1 class="mg-h1" id="mg-hero-title">{{ $t['hero']['title'] }}</h1>
                <p class="mg-lede">{{ $t['hero']['lead'] }}</p>
                <div class="mg-actions">
                    <a class="mg-btn mg-btn--big" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ $t['nav']['signup'] }}</a>
                    <a class="mg-btn mg-btn--ghost mg-btn--big" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ $t['nav']['sandbox'] }}</a>
                </div>
                <p class="mg-micro">{{ $t['hero']['micro'] }}</p>
            </div>
            <figure class="mg-hero__art" data-screen="explore">
                <div class="mg-phone mg-phone--shot"><img src="{{ asset('img/landing-explore.png') }}" width="390" height="844" alt="{{ $t['hero']['shot_alt'] }}"></div>
            </figure>
        </div>
    </section>

    {{-- 2. Four roles, one rent hold. --}}
    <section class="mg-sec mg-sec--surface" id="roles" data-section="roles" aria-labelledby="mg-roles-title">
        <div class="mg-wrap">
            <h2 class="mg-h2" id="mg-roles-title">{{ $t['roles']['title'] }}</h2>
            <p class="mg-lede">{{ $t['roles']['lead'] }}</p>
            <ol class="mg-roles">
                @foreach ($t['roles']['items'] as $key => $role)
                    <li class="mg-role">
                        <figure class="mg-role__shot" data-screen="{{ $key }}">
                            <div class="mg-phone mg-phone--small mg-phone--shot"><img src="{{ asset('img/landing-'.['draft' => 'agent', 'lock' => 'landlord', 'deed' => 'tenant', 'keypad' => 'keypad'][$key].'.png') }}" width="390" height="844" alt="{{ $role['alt'] }}" loading="lazy"></div>
                        </figure>
                        <div class="mg-role__copy">
                            <span class="mg-chip mg-chip--brass">{{ $role['role'] }}</span>
                            <h3>{{ $role['name'] }}</h3>
                            <p>{{ $role['body'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 3. Rule packs and fee caps. --}}
    <section class="mg-sec" id="rules" data-section="rules" aria-labelledby="mg-rules-title">
        <div class="mg-wrap mg-rules">
            <div class="mg-rules__copy">
                <h2 class="mg-h2" id="mg-rules-title">{{ $t['rules']['title'] }}</h2>
                <p class="mg-lede">{{ $t['rules']['lead'] }}</p>
                <div class="mg-seg" role="group" aria-label="{{ $t['rules']['pick'] }}" data-tabs="state">
                    @foreach ($t['rules']['states'] as $key => $state)
                        <button type="button" class="mg-seg__btn" data-tab="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $state['name'] }}</button>
                    @endforeach
                </div>
                <ul class="mg-rows">
                    @foreach ($t['rules']['states'] as $key => $state)
                        <li><span><strong>{{ $state['name'] }}</strong><small>{{ $state['note'] }}</small></span><span class="mg-chip mg-chip--{{ $state['tone'] }}">{{ $state['status'] }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="mg-rules__side">
                <div class="mg-card">
                    <div class="mg-lattice mg-lattice--card" aria-hidden="true"></div>
                    <div class="mg-card__pad">
                        <div class="mg-card__top"><h3>{{ $t['rules']['check_title'] }}</h3><span class="mg-mono">{{ $t['rules']['check_rent'] }}</span></div>
                        <div class="mg-kv"><span>{{ $t['rules']['fee'] }}</span><span class="mg-mono">₦180,000</span></div>
                        <div class="mg-kv"><span>{{ $t['rules']['caution'] }}</span><span class="mg-mono">₦100,000</span></div>
                        @foreach ($t['rules']['states'] as $key => $state)
                            <div class="mg-verdict mg-verdict--{{ $state['tone'] }}" data-panel="state" data-key="{{ $key }}" @if (! $loop->first) data-off @endif>
                                <span class="mg-chip mg-chip--{{ $state['tone'] }}">{{ $state['badge'] }}</span>
                                <p>{{ $state['verdict'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                <figure class="mg-rules__shot" data-screen="quote">
                    <div class="mg-phone mg-phone--small mg-phone--shot"><img src="{{ asset('img/landing-quote.png') }}" width="390" height="844" alt="{{ $t['rules']['shot_alt'] }}" loading="lazy"></div>
                    <figcaption>{{ $t['rules']['shot_caption'] }}</figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- 4. The rent heist: the live counter and the nine moves. --}}
    <section class="mg-band" id="heist" data-section="heist" aria-labelledby="mg-heist-title">
        <div class="mg-wrap">
            <h2 class="mg-h2 mg-h2--board" id="mg-heist-title">{{ $t['heist']['title'] }}</h2>
            <p class="mg-band__lede">{{ $t['heist']['lead'] }}</p>
            <p class="mg-counter"><span class="mg-counter__num" data-heist-total>₦0 stolen</span><span class="mg-counter__lbl">{{ $t['heist']['counter_label'] }}</span></p>

            <div class="mg-attacks" role="group" aria-label="{{ $t['heist']['pick'] }}" data-tabs="attack">
                @foreach ($t['heist']['attacks'] as $key => $attack)
                    <button type="button" class="mg-attack" data-tab="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $attack['label'] }}</button>
                @endforeach
            </div>
            <div class="mg-versus">
                <div class="mg-vs mg-vs--naive">
                    <span class="mg-chip mg-chip--stop">{{ $t['heist']['naive'] }}</span>
                    <p>{{ $t['heist']['naive_body'] }}</p>
                </div>
                <div class="mg-vs mg-vs--held">
                    <span class="mg-chip mg-chip--ok">{{ $t['heist']['held'] }}: held</span>
                    <p class="mg-vs__big">{{ $t['heist']['held_head'] }}</p>
                    @foreach ($t['heist']['attacks'] as $key => $attack)
                        <p data-panel="attack" data-key="{{ $key }}" @if (! $loop->first) data-off @endif>{{ $attack['reply'] }}</p>
                    @endforeach
                </div>
            </div>

            <ul class="mg-moves" aria-label="The nine attacks">
                @foreach ($t['heist']['moves'] as $move)
                    <li class="mg-move">{{ $move }}</li>
                @endforeach
            </ul>
            <p class="mg-band__cta"><a class="mg-btn mg-btn--board" data-warm href="{{ url('/console') }}">{{ $t['heist']['cta'] }}</a></p>
        </div>
    </section>

    {{-- 5. How every rent hold settles. --}}
    <section class="mg-sec mg-sec--surface" id="settle" data-section="settle" aria-labelledby="mg-settle-title">
        <div class="mg-wrap">
            <h2 class="mg-h2" id="mg-settle-title">{{ $t['settle']['title'] }}</h2>
            <ol class="mg-steps">
                @foreach ($t['settle']['steps'] as $step)
                    <li class="mg-step">
                        <span class="mg-step__num" aria-hidden="true">{{ $step['n'] }}</span>
                        <h3>{{ $step['name'] }}</h3>
                        <p>{{ $step['body'] }}</p>
                        <p class="mg-step__chip"><span class="mg-chip {{ $loop->last ? 'mg-chip--stop' : ($loop->first ? 'mg-chip--brass' : 'mg-chip--ok') }}">{{ $step['chip'] }}</span></p>
                    </li>
                @endforeach
            </ol>
            <p class="mg-micro">{{ $t['settle']['note'] }}</p>
        </div>
    </section>

    {{-- 6. Closing band: the judge sandbox, then the footer. --}}
    <section class="mg-close" id="sandbox" data-section="sandbox" aria-labelledby="mg-close-title">
        <div class="mg-lattice mg-lattice--cream" aria-hidden="true"></div>
        <div class="mg-wrap">
            <h2 class="mg-h2 mg-h2--close" id="mg-close-title">{{ $t['sandbox']['title'] }}</h2>
            <p class="mg-close__lede">{{ $t['sandbox']['lead'] }}</p>
            <div class="mg-actions">
                <a class="mg-btn mg-btn--cream mg-btn--big" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ $t['sandbox']['cta'] }}</a>
                <a class="mg-btn mg-btn--outline-cream mg-btn--big" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ $t['sandbox']['signup'] }}</a>
            </div>
            <p class="mg-close__fine">{{ $t['sandbox']['sms'] }}</p>
            <p class="mg-close__fine">{{ $t['sandbox']['custody'] }}</p>
        </div>
    </section>

    <footer class="mg-foot">
        <div class="mg-wrap">
            <p class="mg-foot__close">Rent is the biggest payment most Nigerians make in a year. It deserves the same escrow every big purchase gets. MaiGida is that escrow.</p>
            <div class="mg-foot__cols">
                <div>
                    <h3>Product</h3>
                    <a href="{{ url('/about') }}">About &amp; the laws</a>
                    <a href="/app/">Open the app</a>
                </div>
                <div>
                    <h3>Judges</h3>
                    <a data-warm href="{{ url('/console') }}">Judge Console</a>
                    <a data-warm href="{{ route('warden-kobo.judge.signup') }}">Sandbox access</a>
                </div>
                <div>
                    <h3>Honesty</h3>
                    <p>Live Naira custody runs through a CBN-licensed bank/trustee FBO partner. In sandbox mode, no real money moves — ever.</p>
                </div>
            </div>
            <p class="mg-foot__legal">© 2026 MaiGida. Built on an open-source escrow package.</p>
        </div>
    </footer>

</main>
</body>
</html>
