<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>MaiGida — Your rent reaches the real landlord</title>
    <meta name="description" content="MaiGida holds annual rent in escrow: the landlord sees it held, the flat is marked keys ready, and the money moves only when the tenancy starts.">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
    <script src="/js/heist-total.js" async></script>
</head>
<body class="mg-page">

{{-- MaiGida landing (MG-R12.1, EDGE-R1): one static page for everyone — no session, no cookie,
     no database work — cached at the edge. The Tubali craft: warm plaster ground, Tubali
     Terracotta, Zankwaye pinnacles, Hausa clay diamond lattice. 390px first. --}}
<header class="mg-head">
    <div class="mg-wrap mg-head__in">
        <a class="mg-brand" href="/">
            <span class="mg-brand__mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg></span>
            <span class="mg-brand__name">MaiGida</span>
        </a>
        <nav class="mg-head__nav" aria-label="Main">
            <a href="{{ url('/about') }}">About</a>
            <a class="mg-btn mg-btn--ghost mg-head__optional" data-warm href="{{ route('warden-kobo.judge.signup') }}">Judges: try the sandbox</a>
            <a class="mg-btn" data-warm href="{{ route('warden-kobo.member.signup') }}"><span class="mg-head__full">Create your account</span><span class="mg-head__short">Sign up</span></a>
        </nav>
    </div>
</header>

<main id="main">

    {{-- 1. Hero: the promise, and the app itself on a phone. --}}
    <section class="mg-hero" aria-labelledby="mg-hero-title">
        <div class="mg-wrap mg-hero__in">
            <div class="mg-hero__copy">
                <p class="mg-kicker">MaiGida · Annual rent escrow</p>
                <h1 class="mg-h1" id="mg-hero-title">Your rent reaches the real landlord.</h1>
                <p class="mg-lede">Pay your annual rent into a MaiGida hold. The landlord sees it held, the flat is marked keys&nbsp;ready, and the money moves only when the tenancy starts. If the keys never come, the rent comes back.</p>
                <div class="mg-actions">
                    <a class="mg-btn mg-btn--big" data-warm href="{{ route('warden-kobo.member.signup') }}">Create your account</a>
                    <a class="mg-btn mg-btn--ghost mg-btn--big" data-warm href="{{ route('warden-kobo.judge.signup') }}">Judges: try the sandbox</a>
                </div>
                <p class="mg-micro">Sandbox preview · no real money moves.</p>
            </div>
            <div class="mg-hero__art" aria-hidden="true">
                <div class="mg-phone">
                    <div class="mg-phone__crown" aria-hidden="true"></div>
                    <div class="mg-phone__head">
                        <span class="mg-phone__brand">MaiGida</span>
                        <span class="mg-phone__pill">Explore</span>
                    </div>
                    <div class="mg-phone__body">
                        <div class="mg-flat">
                            <div class="mg-flat__art" aria-hidden="true"></div>
                            <span class="mg-flat__tag">Verified</span>
                            <div class="mg-flat__pad">
                                <strong>2-bed flat · Barnawa GRA, Kaduna</strong>
                                <span class="mg-flat__sum">₦1,200,000 rent · ₦120,000 agency</span>
                                <span class="mg-chip mg-chip--ok">All-in Year-1: ₦1,320,000</span>
                            </div>
                        </div>
                        <div class="mg-flat">
                            <div class="mg-flat__art mg-flat__art--b" aria-hidden="true"></div>
                            <span class="mg-flat__tag mg-flat__tag--ext">External · Unverified</span>
                            <div class="mg-flat__pad">
                                <strong>3-bed flat · Gwarinpa, Abuja</strong>
                                <span class="mg-flat__sum">Run the fee check before you pay</span>
                            </div>
                        </div>
                    </div>
                    <div class="mg-phone__tabs" aria-hidden="true"><span class="is-on">Explore</span><span>Holds</span><span>Check</span><span>Inbox</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. How it works: three steps. --}}
    <section class="mg-sec mg-sec--surface" aria-labelledby="mg-how-title">
        <div class="mg-wrap">
            <h2 class="mg-h2" id="mg-how-title">Three steps, one hold</h2>
            <ol class="mg-steps">
                <li class="mg-step">
                    <span class="mg-step__num" aria-hidden="true">1</span>
                    <h3>Check the quote</h3>
                    <p>Paste the agent's message. MaiGida audits every fee against the state's own rule pack and tells you what to refuse — before you pay anything.</p>
                </li>
                <li class="mg-step">
                    <span class="mg-step__num" aria-hidden="true">2</span>
                    <h3>Lock the deed</h3>
                    <p>Landlord and tenant approve the same deed, in English, Hausa or Pidgin. Both sides see the full year-1 total. No side can change a word after approval.</p>
                </li>
                <li class="mg-step">
                    <span class="mg-step__num" aria-hidden="true">3</span>
                    <h3>Fund the hold</h3>
                    <p>Pay by bank transfer into your own virtual account. The hold is marked keys&nbsp;ready, the tenant collects the key with a single-use code, and the landlord is paid.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- 3. Where the money goes: one labelled example. --}}
    <section class="mg-sec" aria-labelledby="mg-money-title">
        <div class="mg-wrap mg-money">
            <div class="mg-money__copy">
                <h2 class="mg-h2" id="mg-money-title">Where the money goes</h2>
                <p class="mg-lede">The hold pays out two ways, and everyone sees the plan before a naira moves. If the handover goes well, the landlord is paid in full. If the tenant walks away before the keys, the rent comes back.</p>
                <p class="mg-micro">The 10% agency cap in the example is a MaiGida platform rule, not law — the honest labels for each state are on <a href="{{ url('/about') }}">the About page</a>.</p>
            </div>
            <div class="mg-example" data-example>
                <p class="mg-example__label"><span class="mg-chip mg-chip--brass">Example</span></p>
                <dl class="mg-example__rows">
                    <div><dt>2-bed flat, Barnawa GRA · rent</dt><dd>₦1,200,000</dd></div>
                    <div><dt>Agency fee (capped at 10%)</dt><dd>₦120,000</dd></div>
                    <div class="mg-example__total"><dt>Held total</dt><dd>₦1,320,000</dd></div>
                </dl>
                <div class="mg-example__split">
                    <div>
                        <h3><span class="mg-chip mg-chip--ok">Keys ready</span></h3>
                        <p>Landlord paid ₦1,320,000. Tenant walks in with a working key.</p>
                    </div>
                    <div>
                        <h3><span class="mg-chip mg-chip--stop">Keys never ready</span></h3>
                        <p>Tenant refunded ₦1,320,000. The agent keeps nothing.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. The app's own screens. --}}
    <section class="mg-sec mg-sec--surface" aria-labelledby="mg-screens-title">
        <div class="mg-wrap">
            <h2 class="mg-h2" id="mg-screens-title">One app, every side of the rent</h2>
            <p class="mg-lede">The Flutter app runs on Android, iPhone and the web — the same four tabs for landlords, tenants and agents.</p>
            <div class="mg-shots">
                <figure class="mg-shot" data-screen="explore">
                    <div class="mg-phone mg-phone--small">
                        <div class="mg-phone__crown" aria-hidden="true"></div>
                        <div class="mg-phone__head"><span class="mg-phone__brand">MaiGida</span><span class="mg-phone__pill">Explore</span></div>
                        <div class="mg-phone__body">
                            <div class="mg-flat"><div class="mg-flat__art" aria-hidden="true"></div><span class="mg-flat__tag">Verified</span><div class="mg-flat__pad"><strong>2-bed · Barnawa GRA</strong><span class="mg-flat__sum">₦1,320,000 all-in</span></div></div>
                            <div class="mg-flat"><div class="mg-flat__art mg-flat__art--b" aria-hidden="true"></div><span class="mg-flat__tag mg-flat__tag--ext">External · Unverified</span><div class="mg-flat__pad"><strong>3-bed · Gwarinpa</strong><span class="mg-flat__sum">Check fees first</span></div></div>
                        </div>
                        <div class="mg-phone__tabs" aria-hidden="true"><span class="is-on">Explore</span><span>Holds</span><span>Check</span><span>Inbox</span></div>
                    </div>
                    <figcaption>Explore flats — honest all-in totals, verified and external.</figcaption>
                </figure>
                <figure class="mg-shot" data-screen="quote">
                    <div class="mg-phone mg-phone--small">
                        <div class="mg-phone__crown" aria-hidden="true"></div>
                        <div class="mg-phone__head"><span class="mg-phone__brand">Check Quote</span><span class="mg-phone__pill">Lagos</span></div>
                        <div class="mg-phone__body">
                            <div class="mg-audit">
                                <div class="mg-audit__row"><span>Agency 15% (₦375,000)</span><span class="mg-chip mg-chip--stop">Over 10% law</span></div>
                                <div class="mg-audit__row"><span>Caution + inspection (₦215,000)</span><span class="mg-chip mg-chip--stop">Refused</span></div>
                                <div class="mg-audit__row mg-audit__row--sum"><span>Legal total</span><strong>₦2,750,000</strong></div>
                            </div>
                            <p class="mg-rule">You save ₦340,000 in refused fees.</p>
                        </div>
                        <div class="mg-phone__tabs" aria-hidden="true"><span>Explore</span><span>Holds</span><span class="is-on">Check</span><span>Inbox</span></div>
                    </div>
                    <figcaption>Check a quote — every fee against the state's own rule pack.</figcaption>
                </figure>
                <figure class="mg-shot" data-screen="deed">
                    <div class="mg-phone mg-phone--small">
                        <div class="mg-phone__crown" aria-hidden="true"></div>
                        <div class="mg-phone__head"><span class="mg-phone__brand">The Deed</span><span class="mg-phone__pill">Review</span></div>
                        <div class="mg-phone__body">
                            <div class="mg-deed">
                                <p><mark>Annual rent</mark> of ₦1,200,000 is held by MaiGida for <mark>the tenant</mark> until the flat is marked keys ready.</p>
                                <div class="mg-split" aria-hidden="true"><span class="mg-split__a"></span><span class="mg-split__b"></span></div>
                                <div class="mg-split__legend" aria-hidden="true"><span>Tenant refund</span><span>Landlord</span></div>
                                <p class="mg-deed__lock">Locked · deed fingerprint unchanged</p>
                            </div>
                        </div>
                        <div class="mg-phone__tabs" aria-hidden="true"><span>Explore</span><span>Holds</span><span class="is-on">Check</span><span>Inbox</span></div>
                    </div>
                    <figcaption>Review the deed — plain words, in English, Hausa or Pidgin.</figcaption>
                </figure>
                <figure class="mg-shot" data-screen="keypad">
                    <div class="mg-phone mg-phone--small">
                        <div class="mg-phone__crown" aria-hidden="true"></div>
                        <div class="mg-phone__head"><span class="mg-phone__brand">Key Code</span><span class="mg-phone__pill">Handover</span></div>
                        <div class="mg-phone__body">
                            <div class="mg-keypad">
                                <div class="mg-wells" aria-hidden="true"><span>5</span><span>8</span><span>3</span><span>9</span></div>
                                <div class="mg-keys" aria-hidden="true">
                                    @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit)
                                        <span>{{ $digit }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="mg-phone__tabs" aria-hidden="true"><span>Explore</span><span>Holds</span><span>Check</span><span class="is-on">Inbox</span></div>
                    </div>
                    <figcaption>Sun-readable keypad — one single-use code opens the handover.</figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- 5. The laws, honestly labelled. --}}
    <section class="mg-sec" aria-labelledby="mg-laws-title">
        <div class="mg-wrap">
            <h2 class="mg-h2" id="mg-laws-title">The rules, by state — honestly labelled</h2>
            <div class="mg-laws">
                <div class="mg-law">
                    <h3>Kaduna</h3>
                    <p><strong>10% agency cap — a MaiGida platform rule, not law.</strong> Kaduna's Landlord and Tenant Law No. 17, 2018 carries no statutory agency fee cap.</p>
                </div>
                <div class="mg-law">
                    <h3>FCT Abuja</h3>
                    <p><strong>10% agency cap — a platform rule, not law.</strong> An optional 12-month advance-rent cap follows the FCT Rental Payments (Regulation) Bill (HB. 2839) — proposed, not yet law, off by default.</p>
                </div>
                <div class="mg-law">
                    <h3>Lagos</h3>
                    <p><strong>Statutory caps — law.</strong> 10% single-agent fee, 10% legal fee, and unofficial inspection fees refused, under Section 32(2)(a), LASRERA. Some prime areas are exempt under the 2011 Tenancy Law.</p>
                </div>
            </div>
            <p class="mg-micro">Every citation, footnote and exemption is on <a href="{{ url('/about') }}">the About page</a>.</p>
        </div>
    </section>

    {{-- 6. The heist dare: the live counter and the nine moves. --}}
    <section class="mg-band" aria-labelledby="mg-heist-title">
        <div class="mg-wrap">
            <h2 class="mg-h2 mg-h2--board" id="mg-heist-title">Rob this deal if you can.</h2>
            <p class="mg-band__lede">A funded ₦1,320,000 hold sits in the judge's sandbox. Nine attacks are on the console — duplicate webhooks, double releases, swapped accounts, hostile agents, edited deeds. The vault keeps the full ledger of every attack, and the counter below is live.</p>
            <p class="mg-counter"><span class="mg-counter__num" data-heist-total>₦0 stolen</span><span class="mg-counter__lbl">live total across every heist ever tried</span></p>
            <ul class="mg-moves" aria-label="The nine attacks">
                @foreach (['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Time travel', 'Edit the approved text', 'Add a fee at the door'] as $move)
                    <li class="mg-move">{{ $move }}</li>
                @endforeach
            </ul>
            <p class="mg-band__cta"><a class="mg-btn mg-btn--board" data-warm href="{{ url('/console') }}">Judges: open the console</a></p>
        </div>
    </section>

    {{-- 7. Close and footer. --}}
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
            <p class="mg-foot__legal">© 2026 MaiGida. Escrow, held in plain sight.</p>
        </div>
    </footer>

</main>
</body>
</html>
