<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>About MaiGida — the verified laws and the custody honesty</title>
    <meta name="description" content="The verified Nigerian legal citations behind MaiGida's rule packs, and the honest note on who holds your money.">
    <link rel="stylesheet" href="/css/theme.css">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/warm.js" async></script>
</head>
<body class="mg-page">

{{-- /about (MG-R12.1, MG-R2, MG-R6.3): the verified law citations behind every State Rule Pack,
     plainly labelled platform-rule-or-law, plus the CBN custody honesty. --}}
<header class="mg-head">
    <div class="mg-wrap mg-head__in">
        <a class="mg-brand" href="/">
            <span class="mg-brand__mark" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg></span>
            <span class="mg-brand__name">MaiGida</span>
        </a>
        <nav class="mg-head__nav" aria-label="Main">
            <a class="mg-btn" data-warm href="{{ route('warden-kobo.member.signup') }}"><span class="mg-head__full">Create your account</span><span class="mg-head__short">Sign up</span></a>
        </nav>
    </div>
</header>

<main id="main" class="mg-about">
    <div class="mg-wrap">
        <p class="mg-kicker">About MaiGida</p>
        <h1 class="mg-h1">What the rules are, and who holds the money.</h1>
        <p class="mg-lede">MaiGida holds annual rent in escrow until the flat is marked keys ready. Every fee cap we enforce is either a state's own law or a MaiGida platform rule — and we always say which is which. Here are the verified citations.</p>

        <section aria-labelledby="mg-laws-h" class="mg-about__sec">
            <h2 class="mg-h2" id="mg-laws-h">The verified laws</h2>
            <div class="mg-about__laws">
                <div class="mg-about__law">
                    <h3>Kaduna State</h3>
                    <p>The 10% agency cap MaiGida enforces in Kaduna is <strong>a platform rule, not law</strong>. The state's own statute — <cite>Kaduna State Landlord and Tenant Law No. 17, 2018</cite> — carries no statutory agency fee cap.</p>
                </div>
                <div class="mg-about__law">
                    <h3>FCT Abuja</h3>
                    <p>The 10% agency cap in the FCT is <strong>a platform rule, not law</strong>. The optional 12-month advance-rent cap follows the <cite>FCT Rental Payments (Regulation) Bill (HB. 2839)</cite> — a proposed regulation, not yet law, and off by default.</p>
                </div>
                <div class="mg-about__law">
                    <h3>Lagos State</h3>
                    <p>The caps in Lagos are <strong>law</strong>: a maximum 10% single-agent fee (15% combined multi-agent), a maximum 10% legal/agreement fee, caution deposits banned, and unofficial inspection fees refused, under <cite>Section 32(2)(a), Lagos State Real Estate Regulatory Authority (LASRERA) Law</cite> and Lagos Ministry of Housing guidance.</p>
                    <p class="mg-micro">Exemptions: under the <cite>Lagos State Tenancy Law 2011</cite>, the statutory caps do not apply to Apapa, Ikeja GRA, Ikoyi and Victoria Island. MaiGida still applies its own platform caps there, and says so on the flat's fee check.</p>
                </div>
            </div>
        </section>

        <section aria-labelledby="mg-custody-h" class="mg-about__sec">
            <h2 class="mg-h2" id="mg-custody-h">Who holds the money</h2>
            <p>MaiGida never holds your rent itself. Live Naira custody operates through a <strong>CBN-licensed bank/trustee partner, held FBO — for the benefit of — the tenant and landlord named on the deed</strong>. Every payout follows the plan both sides approved, and the full ledger of every hold can be checked at any time.</p>
            <p><strong>In sandbox mode, no real money moves.</strong> The virtual accounts, transfers and payouts you see in the sandbox demonstrate the exact same payment plan on simulated funds — so a judge can break it without a naira at risk.</p>
        </section>

        <section aria-labelledby="mg-who-h" class="mg-about__sec">
            <h2 class="mg-h2" id="mg-who-h">Who does what</h2>
            <p>The <strong>landlord</strong> locks the flat and approves the deed. The <strong>tenant</strong> funds the hold and confirms the keys with a single-use code. The <strong>letting agent</strong> is invited by the landlord and, where the state allows it, earns the capped agency fee — never an unofficial fee. If a handover goes wrong, either side opens a dispute and a <strong>human dispute resolver</strong> — never an algorithm — decides how the hold is allocated, from the evidence both sides file.</p>
        </section>

        <section aria-labelledby="mg-fees-h" class="mg-about__sec">
            <h2 class="mg-h2" id="mg-fees-h">What MaiGida charges</h2>
            <p>The fee check is free. Locking a deed, funding the hold and getting paid are all part of the same platform fee shown before you approve anything — there is no unofficial inspection fee and no hidden charge anywhere in the flow.</p>
        </section>

        <p class="mg-about__cta"><a class="mg-btn mg-btn--big" data-warm href="{{ route('warden-kobo.member.signup') }}">Create your account</a> <a class="mg-btn mg-btn--ghost mg-btn--big" href="/app/">Open the app</a></p>
    </div>
</main>

<footer class="mg-foot">
    <div class="mg-wrap">
        <p class="mg-foot__legal">© 2026 MaiGida. Escrow, held in plain sight.</p>
    </div>
</footer>
</body>
</html>
