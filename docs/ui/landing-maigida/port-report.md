# MaiGida landing port report (27 Nov 2026)

Source: Antigravity `maigida-taste/index.html` (approved). Visual language: `docs/ui/mocks/mai-gida.html`. Nothing pushed.

## Ported

All five sections, in the mock's order, on the existing `/` route (still static, edge-cached, no session, no DB):

1. Hero (kicker, "Yearly rent escrow for Nigeria", lead, two buttons, phone frame).
2. Four roles, one rent hold (agent draft, landlord lock, tenant deed, handover keypad).
3. Rule packs and fee caps (Kaduna / FCT Abuja / Lagos switcher, "15% fee + caution" draft-check card).
4. Rob this deal if you can: live `/wk/heist-total` counter kept (`data-heist-total`, `heist-total.js` unchanged), four-attack switcher, the nine moves, console link.
5. How every rent hold settles (3 steps) and the judge-sandbox closing band.

Files: `mai-gida/resources/views/landing.blade.php`, `mai-gida/lang/en/landing.php` (new, all copy), `mai-gida/public/css/app.css` (appended block), `mai-gida/public/js/landing.js` (new, two switchers), `mai-gida/public/img/landing-{explore,quote,agent,landlord,tenant,keypad}.png`, `mai-gida/tests/Feature/LandingPageTest.php`.

## Refined to the app, and why

- Header is the app's Tubali red band with the lattice frieze under it (mock used a cream nav). Closing band is red again, so the page opens and closes like the app.
- Phone mock tokens only: `--brand #8d3314`, plaster ground, Besley / Hanken Grotesk / IBM Plex Mono (already self-hosted in `public/fonts`). The mock loaded Besley and Albert Sans from Google Fonts and used sharp corners; dropped both (font-src 'self', and the app uses 18px cards, pill chips, 12px buttons).
- Cards use the app's lattice band, chips and segmented toggle instead of the mock's pills and left-border stop/ok boxes (the phone mock bans left stripes).
- The mock's mocked-up role workbench (HTML imitations of screens, plus an interactive keypad) is replaced by real Flutter screenshots in phone frames.
- Copy corrected to what the system does and to the public-page rule (no "kobo", no "sha256", no other product named, enforced by `WebSurfacesTest`):
  - Release pays landlord ₦1,200,000 and agent ₦120,000 (checked against `PayoutPlanner` seller + carrier legs and the Flutter deed screen). The previous landing said "Landlord paid ₦1,320,000", which was wrong; removed.
  - Heist replies use the package's real reply strings (`wk::heist.reply.*`). The mock's invented naive-wallet amounts (₦1,420,000, ₦1,500,000, ₦2,640,000) and exception names were dropped; the naive side is described, not quantified.
  - Dropped "Same judge access code as WaybillSafe and InputRun" and the "Sibling apps" footer column (apps never name each other).
  - Added the honesty lines: sandbox processor, not a deposit holder, CBN-licensed partner needed, SMS simulated, a person decides disputes.
- Without JS the first state and first attack show; buttons then do nothing (`shortcut`, acceptable for a static page).

## Screenshots used (current, mid-rebuild)

Flutter shots from `docs/ui/flutter-web/390-*.png` as of 27 Nov ~12:22, copied at that moment. A sibling worker is rebuilding the Flutter shared pieces, so these show the pre-rebuild look. Re-copy after it lands (six `cp` commands, names above).

## Tests

All from `mai-gida/`, pgsql, narrow filters:
- Red first: `LandingPageTest.php` 3 failed before the port.
- After: `vendor/bin/pest tests/Feature/LandingPageTest.php tests/Feature/WebSurfacesTest.php tests/Arch` = 13 passed (147 assertions), including the zero-query/no-cookie landing test and the plain-copy test.
- Live: http://127.0.0.1:8210/ serves the new page (5 `data-section` markers). Playwright at 360/390/1024/1440: horizontal overflow 0, console errors 0.
- Screenshots: `docs/ui/shots/mai-gida/landing-{360,390,1024,1440}.png` (full page, gitignored per repo rule).

## Remaining differences vs the mock

- Hero H1 follows the mock ("Yearly rent escrow for Nigeria"); "Your rent reaches the real landlord." is now the lead's first sentence.
- No interactive workbench, keypad or inspector panel, and no pinned-chapters scroll moment (those need the mock's `system.js` / `moments.js` bundle).
- No dropdown nav menu; header has four anchors on wide screens and Sign up only on phones.
- Only Flutter screens that exist were shown (no landlord-keys-ready or receipt frames).
- Not checked: Safari, real-device load time, `/about` and `/console` headers (they share `.mg-head`, so they are now red too; the page tests pass but I did not view them).
