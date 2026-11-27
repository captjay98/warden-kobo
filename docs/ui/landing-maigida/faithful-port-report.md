# MaiGida landing: faithful port report (27 Nov 2026)

Replaces the re-interpreted port in 59a6b5e (see `port-report.md`). The authority is the approved mock
`~/.gemini/antigravity/brain/b75f44c5-4159-4016-9398-cd8a5d71c674/scratch/maigida-taste/index.html` and its `assets/`.

## What was done

- `mai-gida/resources/views/landing.blade.php` is the mock's markup, line for line: same `<html>` switches
  (`data-type="software" data-radius="sharp" data-buttons="block" data-motion`), cream nav with the Workbench
  dropdown and phone toggle, split hero with the drawn Tubali deed phone, role workbench with the keypad,
  rule-pack switcher, dark heist band, pinned-chapters settle steps, dark closing band and footer.
- The mock's assets are copied unchanged to `mai-gida/public/landing/assets/` (system.css/js, ui/cards.css + ui.js,
  motion.css, backgrounds.css, layout.css/js, icons/icon.css, moments/moments.js + lib.js,
  moments/pinned-chapters/moment.css/js) plus `public/landing/favicon.svg`. 396 KB in total. Only what the page loads was
  copied; the demo/lab pages, the icon demo folder and unused fragments were left out.
- The mock's inline `<style>` is `public/landing/landing.css`, and its inline `<script>` is `public/landing/landing.js`.
  Both keep the mock's rules and code, with only the changes listed below.
- Removed as dead code: `public/js/landing.js` and `lang/en/landing.php`, which only the old page used. Kept:
  `public/img/landing-*.png` and `public/css/app.css`. `/about`, `/console` and `/l/` still use app.css, and the
  PNGs may be wanted elsewhere.

## Sections 1:1

Each pair (mock left, port right) is in `docs/ui/landing-maigida/pairs/<width>-<section>.png` (untracked).
Sizes and the share of pixels that differ come from `pairs/results.json`, made by `pairs.mjs`
(reduced motion, wait for fonts and 2.8 s). Differences are counted when RGB distance is over 48.

| Section | 1440: mock / port size, diff | 390: mock / port size, diff | 1:1? |
|---|---|---|---|
| Nav | 1440x72 / 1440x72, 0% | 390x56 / 390x56, 0% | yes |
| Hero | 1440x900 / same, 0.32% | 390x900 / same, 0.77% | yes; only the copy changes below (kicker, lead, "Total held", hash line) |
| Workbench + keypad | 1440x900 / same, 0.15% | 390x1800 / same, 0.42% | yes; the live keypad entering 4829 matches (`1440-keypad-live-*.png`) |
| Rule packs | 1440x900 / same, 0.17% | 390x960 / same, 0.66% | yes; Abuja and Lagos small lines changed |
| Heist | 1440x900 / same, 1.16% | 390x1801 / same, 1.54% | layout yes; one row adds a second line (the nine move names) |
| Settle (pinned chapters) | 1440x900 / same, 0.24% | 390x1151 / same, 0.65% | yes; live scroll checked at 1440: both mount (`data-moments-ready=1`) and pin on step 3 the same way (`1440-flow-pinned-*.png`) |
| Closing + footer | 1440x900 / same, 5.5% | 390x901 / 390x967, 30.33% | **no, not 1:1**: the honest closing line is longer than the mock's, so the CTA sits 16 px lower at 1440 and the band is 66 px taller at 390. Everything below it shifts, which is why the 390 diff is high. The layout is the same. |

The nav dropdown opens on hover the same way in both (`1440-navmenu-*.png`). Small colour differences in all sections come
from the token mapping below. They are below the diff threshold, so they mostly do not count.

## Every deviation from the mock, with the reason

Fonts (rule 1)
- The mock loads Besley and Albert Sans from fonts.googleapis.com. The port self-hosts both: Besley from the existing
  `/fonts/besley-latin-var.woff2`, and Albert Sans as a new file, `/fonts/albert-sans-latin-var.woff2`. That file is the
  Fontsource latin variable woff2, fetched once at build time and committed, with its OFL licence in
  `OFL-AlbertSans.txt`. IBM Plex Mono uses the app's existing `/fonts` files. There is no font preconnect.

Colours ("use the app's real tokens where values differ"), all in `landing.css` with the token named beside each one
- bg #f5efe6 is now --ground #f4ece0; surface #ebe1d3 is now --paper-warm #efe3d2; muted #57483d is now --muted #6b5649;
  accent-ink #f5efe6 is now --on-brand #fcf8f2.
- inverse bg #24160e is now --board #1c120c; inverse surface #30221a is now --board-2 #281a12; inverse ink is now
  --board-text #f4ece0; inverse muted #d1c6bc is now --board-muted #b7a290.
- ok-soft, stop #a81d1d, stop-soft, brass-soft, paper and line #d7cab8 now use the app's --ok-soft, --stop #b42318,
  --stop-soft, --brass-soft, --paper and --hair.
- CTA hover #73280e is now --brand-deep #6b240c. The attack button border #594438 is now --board-line #432d20. The
  lattice SVG cream fill is now #f4ece0. theme-color is now #f4ece0.
- Kept as in the mock because the app has no such token: ok-line, stop-line, brass-line.

Copy: "kobo" and "sha256" (rule 3, WebSurfacesTest)
- Meta description: "refunds every kobo" now reads "refunds every naira".
- Hero kicker: "Held in whole kobo" now reads "Held to the last naira".
- Hero lead: "refunds every kobo" now reads "refunds every naira".
- Deed: "Total held in Kobo" now reads "Total held". "sha256: 8c4e 91a2 … 29f1" now reads "Approved hash: 8c4e 91a2 … 29f1".
- Workbench lead: "beside the balanced Kobo ledger" now reads "beside the balanced ledger". The inspector title
  "…and Kobo ledger" now reads "…and ledger".
- Heist lead: "holding the same kobo" now reads "holding the same money". The card "Warden + Kobo: held" now reads
  "Warden: held", and its aria-label was changed the same way.
- Settle step 1: "pays a kobo" now reads "pays a naira".
- Footer: "Built on Warden + Kobo" now reads "Built on the open-source Warden package". "© 2026 MaiGida · Warden + Kobo"
  now reads "© 2026 MaiGida · Warden".
- "Payload SHA-256 hash" and the "recomputed SHA-256 hash" heist line are kept, because they do not contain the
  string "sha256".

Copy: other products named (rule 3)
- Closing lead: "Same judge access code as WaybillSafe and InputRun." now reads "Use the judge access code from the
  testing instructions."
- Footer column "Sibling apps" (WaybillSafe, InputRun, Handover rules) is now "More" (About and the law, Judge console,
  Handover rules).

Honesty (rule 2)
- Closing lead adds: "no real money moves", "Text messages are simulated, and a person decides every dispute." The mock
  said only "Sandbox money only; no live Paystack." The CBN-licensed partner line is the mock's own and is kept.

Claims that were false against the code
- Lagos: the mock says caution and inspection fees are prohibited. `StateRulePackSeeder` sets only
  `refuse_inspection_fee` for Lagos, so the app does not refuse a caution deposit. The rule-pack row now reads
  "10% cap; inspection fees prohibited". The Lagos verdict in landing.js now reads "…and inspection fees are prohibited."
- FCT Abuja row: "12-month advance rent bill proposed Nov 2026" now reads "12-month advance rent bill (HB. 2839)
  proposed". The seeder cites HB. 2839 but no date, and I could not verify "Nov 2026".

Release and reject amounts (rule 4)
- No change was needed. The mock already says release pays landlord ₦1,200,000 + agent ₦120,000, and reject refunds the
  tenant ₦1,320,000 with the agent getting ₦0. ₦1,320,000 appears only as the total held, which is true.

Live counter (rule 5)
- `data-heist-total` sits on the mock's "₦0 stolen" line in the Warden card. Its fallback text is the same as the mock's.
  `/js/heist-total.js` is loaded as before, so after a heist is tried the line reads "N heists tried, ₦0 stolen".

Links (the mock's anchors that led nowhere)
- The mock's "Start a letting" and "Try the sandbox" buttons jump to #workbench and #heist. In the app they go to member
  sign-up and judge sign-up (with `data-warm`). The closing button goes to judge sign-up.
- The dropdown's "Heist rig" goes to /console.
- The spec needs the landing to list the nine heist moves and link /console (WebSurfacesTest). The mock's "Package heist
  moves wired" row now carries the nine names on a second, muted line, and "All 9 moves on rent vault" links /console.
  This is the one visible layout addition.

Markup
- `data-screen="deed|workbench|quote"` marks the three drawn surfaces for the tests. It is not visible.
- `/js/warm.js` was added, as on the old page.
- The mock's inline script moved to `/landing/landing.js`, which runs at the end of `<body>` as before.

Phone frames
- The mock's only phone is the drawn hero deed, so no Flutter screenshots are used.

## Tests (pgsql, narrow filters)

- Red first: the new `LandingPageTest.php` failed 5 of 5 on the old page (12 assertions).
- Green: `LandingPageTest` + `WebSurfacesTest` passed 12 (161 assertions). The final run with `SecurityAuditTest` and
  `ScaffoldHealthTest` passed 23 (335 assertions).
- `LandingPageTest` checks: the section order; the root switches, nav menu and toggle, the four roles, the three packs,
  the four attacks and the three chapters; that every linked `/landing/` asset exists; that there is no third-party
  URL; that Besley and Albert Sans are self-hosted and their files exist; the release and reject amounts; the honesty
  words; and the live counter.
- `WebSurfacesTest`: the old screenshot assertion (`data-screen` explore/quote/deed/keypad, at least 4) encoded the
  previous port's phones. It now checks the mock's drawn surfaces: deed, workbench, quote and the keypad tab. The
  nine-move, /console, no-kobo, no-sha256 and no-other-product checks are unchanged and pass.
- `php .kiro/hooks/tests/run.php`: 2 of its checks failed, both `build-state` checks that look for other kiro-cli
  sessions in this repo. Other sessions were running at the time, and neither check reads these files.

## Not checked

Safari and Firefox; real devices; the 1024 breakpoint; keyboard focus order in the dropdown; the dark band's contrast
after the token mapping (the muted text is now #b7a290 on #1c120c). I did not run the full `composer test`.
