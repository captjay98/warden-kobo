<!doctype html>
<html lang="en" data-type="software" data-radius="sharp" data-buttons="block" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
{{-- MaiGida landing (MG-R12.1, EDGE-R1): a faithful port of the approved "taste" mock (Antigravity scratch
     maigida-taste/index.html). One static page for everyone: no session, no cookie, no database work, cached
     at the edge. The mock's own assets are served from public/landing/assets; its inline style and script
     live in public/landing/landing.css and landing.js. Every copy change from the mock is listed, with its
     reason, in docs/ui/landing-maigida/faithful-port-report.md. --}}
<title>MaiGida: yearly rent escrow for Nigeria</title>
<meta name="description" content="Hold yearly rent in Nigeria until the keys fit. The landlord locks their account before you pay, release pays both sides, and a reject refunds every naira.">
<meta property="og:type" content="website">
<meta property="og:title" content="MaiGida: yearly rent escrow for Nigeria">
<meta property="og:description" content="Hold yearly rent until the keys fit. Landlord gets the rent, agent gets their fee only on release, and a reject pays the agent nothing.">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/landing/favicon.svg" type="image/svg+xml">
<meta name="theme-color" content="#f4ece0">
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="stylesheet" href="/landing/assets/system.css">
<link rel="stylesheet" href="/landing/assets/ui/cards.css">
<link rel="stylesheet" href="/landing/assets/motion/motion.css">
<link rel="stylesheet" href="/landing/assets/backgrounds/backgrounds.css">
<link rel="stylesheet" href="/landing/assets/layout/layout.css">
<link rel="stylesheet" href="/landing/assets/icons/icon.css">
<link rel="stylesheet" href="/landing/assets/moments/pinned-chapters/moment.css">
<link rel="stylesheet" href="/landing/landing.css">
<script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
<script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
<link rel="modulepreload" href="/landing/assets/moments/moments.js">
<link rel="modulepreload" href="/landing/assets/moments/lib.js">
<link rel="modulepreload" href="/landing/assets/moments/pinned-chapters/moment.js">
<script src="/js/warm.js" async></script>
<script src="/js/heist-total.js" async></script>
</head>
<body>

<header class="nav">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Skip to content</a>
    <a class="nav__logo" href="#top">
      <span class="zaure-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg>
      </span>
      MaiGida
    </a>
    <nav class="nav__links" aria-label="Main">
      <div class="nav__item">
        <a class="nav__link" href="#workbench">Workbench <svg class="chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <div class="nav__menu">
          <div class="wrap grid">
            <div class="menu-col span-3"><p class="t-label">Roles</p><a href="#workbench">Agent draft<span>State rule pack checks</span></a><a href="#workbench">Landlord lock<span>Confirmed payout account</span></a></div>
            <div class="menu-col span-3"><p class="t-label">Handover</p><a href="#workbench">Tenant codes<span>Release or zero-pay reject</span></a><a href="{{ url('/console') }}">Heist rig<span>Attacks on a live vault</span></a></div>
          </div>
        </div>
      </div>
      <div class="nav__item"><a class="nav__link" href="#rules">Rules</a></div>
      <div class="nav__item"><a class="nav__link" href="#heist">Heist</a></div>
      <div class="nav__item"><a class="nav__link" href="#flow">Handover</a></div>
    </nav>
    <div class="nav__actions">
      <a class="nav__link" data-warm href="{{ route('warden-kobo.judge.signup') }}">Try the sandbox</a>
      <a class="btn btn--primary" data-warm href="{{ route('warden-kobo.member.signup') }}">Start a letting</a>
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu"><svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>
  </div>
</header>

<main id="top">
  <!-- 1. HERO (split) -->
  <section class="hero hero--split" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text grid hero__grid">
      <div class="hero__text span-5">
        <p class="hero__kicker">Kaduna, Abuja, and Lagos · Held to the last naira</p>
        <h1 id="hero-h">Yearly rent escrow for Nigeria</h1>
        <p class="hero__lead">Your rent reaches the real landlord. Hold ₦1,320,000 until the keys fit; release pays both sides together, and a reject refunds every naira while the agent gets ₦0.</p>
        <div class="btn-row">
          <a class="btn btn--primary" data-warm href="{{ route('warden-kobo.member.signup') }}">Start a letting</a>
          <a class="btn btn--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">Try the sandbox</a>
        </div>
      </div>
      <div class="hero__media tubali-phone span-6 start-7" data-screen="deed" role="img" aria-label="MaiGida tenancy deed on Makuba plaster showing landlord locked payout account and release-only agent fee">
        <svg class="zankwaye" viewBox="0 0 390 14" preserveAspectRatio="none" aria-hidden="true">
          <path d="M0 14h24l8-11 8 11h58l8-11 8 11h58l8-11 8 11h58l8-11 8 11h58l8-11 8 11h24v0H0z" fill="currentColor"/>
        </svg>
        <div class="tubali-bar">
          <div class="tubali-bar__brand">
            <span class="zaure-mark" style="border:1px solid #fcf8f2" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 21V9l8-6 8 6v12"/><path d="M9.5 21v-6.5a2.5 2.5 0 0 1 5 0V21"/></svg>
            </span>
            MaiGida
          </div>
          <div class="tubali-bar__meta">MG-KD-2041<br>Barnawa GRA</div>
        </div>
        <div class="lattice-frieze" aria-hidden="true"></div>
        <div class="tubali-body">
          <div class="deed-top">
            <h3>Tenancy deed</h3>
            <span class="pill-brass">Kaduna · Platform rule</span>
          </div>
          <div class="kv-row"><span>Annual rent, 2-bed flat</span><span class="mono">₦1,200,000</span></div>
          <div class="kv-row"><span>Agency fee (10% cap, release only)</span><span class="mono">₦120,000</span></div>
          <div class="kv-row kv-row--total"><span>Total held</span><span class="mono">₦1,320,000</span></div>
          <div class="seal-box">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
              <strong style="color:var(--mg-ok)">Landlord payout locked</strong>
              <span class="mono">••••8821</span>
            </div>
            <span>Alhaji Musa Bello · Checked again at release</span>
          </div>
          <div class="mono" style="font-size:13px;color:var(--p-muted)">Approved hash: 8c4e 91a2 … 29f1</div>
          <button class="phone-cta" type="button">Approve this exact letting</button>
        </div>
      </div>
    </div></div>
  </section>

  <!-- 2. APP-FRAME WORKBENCH -->
  <section class="section" id="workbench" aria-labelledby="workbench-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5"><h2 id="workbench-h">Four roles, one rent hold</h2></div>
        <div class="span-6 start-7">
          <p>Switch roles to inspect the agent draft, the landlord payout lock, the tenant handover codes, and the live Warden checks beside the balanced ledger.</p>
        </div>
      </div>
      <div class="ui app fill" data-screen="workbench" role="img" aria-label="MaiGida interactive role workbench and Warden commit inspector">
        <div class="app__pane">
          <div class="role-tabs" role="tablist" aria-label="Role view switcher">
            <button class="role-tab" role="tab" aria-selected="true" data-role="draft" type="button">Draft a letting</button>
            <button class="role-tab" role="tab" aria-selected="false" data-role="landlord" type="button">Lock payout</button>
            <button class="role-tab" role="tab" aria-selected="false" data-role="tenant" type="button">Handover codes</button>
            <button class="role-tab" role="tab" aria-selected="false" data-role="keypad" type="button">Enter code</button>
          </div>
          <div id="role-stage"></div>
        </div>
        <div class="app__pane">
          <strong style="font-size:15px">Warden commit inspector and ledger</strong>
          <div class="inspector-list">
            <div class="inspector-row"><span>Payload SHA-256 hash</span><span class="pill-ok">Match</span></div>
            <div class="inspector-row"><span>LandlordApprovalCondition</span><span class="pill-ok">Verified ••••8821</span></div>
            <div class="inspector-row"><span>DoubleLettingCondition</span><span class="pill-ok">1 active hold</span></div>
            <div class="inspector-row"><span>StateRulePackCondition</span><span class="pill-brass">Kaduna · 10% rule</span></div>
            <div class="inspector-row"><span>LedgerVerifier (hold:2041)</span><span class="mono" style="font-size:13px">Dr ₦1,320,000 = Cr ₦1,320,000</span></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. STATE RULE PACKS -->
  <section class="section" id="rules" aria-labelledby="rules-h">
    <div class="wrap grid">
      <div class="span-5">
        <div class="section-head">
          <h2 id="rules-h">Rule packs and fee caps</h2>
          <p>Every fee cap states whether it is state law, a platform rule, or a proposed bill.</p>
        </div>
        <div class="role-tabs" role="group" aria-label="Choose state rule pack">
          <button class="role-tab" aria-selected="true" data-state="kaduna" type="button">Kaduna</button>
          <button class="role-tab" aria-selected="false" data-state="abuja" type="button">FCT Abuja</button>
          <button class="role-tab" aria-selected="false" data-state="lagos" type="button">Lagos</button>
        </div>
        <ul class="rows" style="margin-top:16px">
          <li><span class="rows__name">Kaduna pack<small>2018 law sets no fee cap; 10% is a platform rule</small></span><span class="rows__value">Platform rule</span></li>
          <li><span class="rows__name">FCT Abuja pack<small>12-month advance rent bill (HB. 2839) proposed, off by default</small></span><span class="rows__value">Proposed</span></li>
          <li><span class="rows__name">Lagos reference pack<small>10% cap; caution and inspection fees banned</small></span><span class="rows__value">Law</span></li>
        </ul>
      </div>
      <div class="span-6 start-7 deed-frame" data-screen="quote" role="img" aria-label="Live MaiGida draft fee validation card for Kaduna, FCT Abuja, and Lagos">
        <div class="lattice-frieze" aria-hidden="true"></div>
        <div class="tubali-body">
          <div class="deed-top">
            <h3>Draft check: 15% fee + caution</h3>
            <span class="mono" style="font-size:14px">₦1,200,000 rent</span>
          </div>
          <div class="kv-row"><span>Agency fee (15%)</span><span class="mono">₦180,000</span></div>
          <div class="kv-row"><span>Caution and inspection</span><span class="mono">₦100,000</span></div>
          <div id="state-verdict" class="warn-box">
            <span class="pill-brass" id="state-badge">Platform rule · not law</span>
            <p id="state-msg" style="margin:0;font-size:14px">Refused: 15% agency fee exceeds the 10% cap for Kaduna (platform rule, not law; Kaduna Landlord and Tenant Law 2018 sets no cap).</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. HEIST DARK BAND -->
  <section class="section ground-inverse" id="heist" aria-labelledby="heist-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5">
          <div class="section-head">
            <h2 id="heist-h">Rent heist and security checks</h2>
            <p>Run real HTTP attacks against a funded ₦1,320,000 rent vault beside a naive wallet holding the same money.</p>
          </div>
          <div class="attack-row" role="group" aria-label="Select heist attack">
            <button class="attack-btn" aria-pressed="true" data-atk="swap" type="button">Swap landlord account</button>
            <button class="attack-btn" aria-pressed="false" data-atk="door" type="button">Add caution fee</button>
            <button class="attack-btn" aria-pressed="false" data-atk="hash" type="button">Edit approved hash</button>
            <button class="attack-btn" aria-pressed="false" data-atk="double" type="button">Double release</button>
          </div>
        </div>
        <div class="span-6 start-7 heist-grid" role="img" aria-label="Side by side heist comparison between naive wallet and Warden">
          <div class="heist-card heist-card--naive">
            <span class="pill-stop">Naive wallet: stolen</span>
            <div class="heist-big" id="naive-amt">₦1,200,000</div>
            <p id="naive-why" style="margin:0;font-size:15px">Paid the swapped agent account after approval.</p>
          </div>
          <div class="heist-card heist-card--wk">
            <span class="pill-ok">Warden: held</span>
            <div class="heist-big" data-heist-total>₦0 stolen</div>
            <p id="wk-why" style="margin:0;font-size:15px">WardenTamperException: payout recipient no longer matches landlord lock ••••8821. Zero ledger rows written.</p>
          </div>
        </div>
      </div>
      <ul class="rows" style="margin-top:24px">
        <li><span class="rows__name">Vault hold balance (hold:2041)</span><span class="rows__value mono">₦1,320,000 held · 0 stolen</span></li>
        <li><span class="rows__name">Tampered payout attempts logged</span><span class="rows__value mono">0 ledger rows written</span></li>
        <li><span class="rows__name">Package heist moves wired<small style="display:block;font-weight:400;color:var(--muted)">Duplicate webhook, Double release, Price changed, Account swapped, Hostile agent, Guess the code, Time travel, Edit the approved text, Add a fee at the door</small></span><span class="rows__value mono"><a href="{{ url('/console') }}">All 9 moves on rent vault</a></span></li>
        <li><span class="rows__name">Workspace isolation</span><span class="rows__value mono">Aggregate counter only</span></li>
      </ul>
    </div>
  </section>

  <!-- 5. DEALT MOMENT: PINNED-CHAPTERS -->
  <section class="section" id="flow" style="--h: 2" data-moment="pinned-chapters" aria-labelledby="flow-h">
    <div class="wrap mo-pc__grid">
      <div class="mo-pc__text">
        <h2 id="flow-h">How every rent hold settles</h2>
        <ol class="mo-pc__steps">
          <li class="mo-pc__step">
            <h3>1. Landlord locks the account</h3>
            <p>Before the tenant pays a naira, the landlord confirms ownership and locks their bank account into the draft hash.</p>
            <div class="mo-pc__visual deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><strong>Step 1 · Ownership lock</strong><span class="mono">Alhaji Musa Bello · ••••8821</span><span>Agent cannot alter the rent recipient.</span></div></div>
          </li>
          <li class="mo-pc__step">
            <h3>2. Release pays both in one capture</h3>
            <p>When the keys fit, the tenant gives the release code. Warden splits ₦1,200,000 to the landlord and ₦120,000 to the agent.</p>
            <div class="mo-pc__visual deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><strong>Step 2 · Atomic release</strong><span class="mono">Landlord ₦1,200,000 + Agent ₦120,000</span><span>Double-letting lock stays active for the term.</span></div></div>
          </li>
          <li class="mo-pc__step">
            <h3>3. Reject pays the agent nothing</h3>
            <p>If the flat fails inspection at handover, the reject code refunds all ₦1,320,000 to the tenant and pays the agent ₦0.</p>
            <div class="mo-pc__visual deed-frame"><div class="lattice-frieze"></div><div class="tubali-body"><strong>Step 3 · Zero-pay reject</strong><span class="mono">Tenant ₦1,320,000 · Agent ₦0</span><span>No reward for misdescribed houses.</span></div></div>
          </li>
        </ol>
      </div>
      <div class="mo-pc__visuals frame"></div>
    </div>
  </section>
</main>

<footer class="footer closing footer--dark" id="start" aria-labelledby="close-h">
  <div class="wrap">
    <div class="closing__cta close--type">
      <div class="section-head">
        <h2 id="close-h">Start a letting in the judge sandbox</h2>
        <p class="t-lead">Use the judge access code from the testing instructions. Sandbox money only, no real money moves; no live Paystack. Text messages are simulated, and a person decides every dispute.</p>
      </div>
      <a class="btn btn--primary btn--xl" data-warm href="{{ route('warden-kobo.judge.signup') }}">Start a letting</a>
    </div>
    <div class="closing__links">
      <div class="grid">
        <div class="span-6 stack-5">
          <a class="nav__logo" href="#top">MaiGida</a>
          <p class="footer__lede">Your rent reaches the real landlord. Built on the open-source Warden package; holding customer funds in production requires a CBN-licensed partner.</p>
        </div>
        <div class="span-3 start-7 footer__col"><h3>Surfaces</h3><ul><li><a href="#workbench">Four roles</a></li><li><a href="#rules">State rule packs</a></li><li><a href="#heist">Heist rig</a></li></ul></div>
        <div class="span-3 footer__col"><h3>More</h3><ul><li><a href="{{ url('/about') }}">About and the law</a></li><li><a href="{{ url('/console') }}">Judge console</a></li><li><a href="#flow">Handover rules</a></li></ul></div>
      </div>
      <div class="footer__legal">
        <span>&copy; 2026 MaiGida · Warden</span>
        <span>Kiroween 2026 · Skeleton Crew</span>
      </div>
    </div>
  </div>
</footer>

<script type="module" src="/landing/assets/system.js"></script>
<script type="module" src="/landing/assets/layout/layout.js"></script>
<script type="module" src="/landing/assets/moments/moments.js"></script>
<script src="/landing/landing.js"></script>
</body>
</html>
