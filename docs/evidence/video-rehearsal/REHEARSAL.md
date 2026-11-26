# Demo video rehearsal (19 Nov 2026)

Filming: owner, scheduled. Nothing here is an open blocker.

**Environment.** Local sandbox, not the live apps: the live apps need the judge access code, which this run does not have. WaybillSafe on 127.0.0.1:8301 and InputRun on 127.0.0.1:8302 (`php artisan serve`, 8 workers, own databases `wk_rh_*`, a local-only access code, InputRun's agent answered by the repo's mock agent on 8390). Browser: Playwright Chromium, 1440 x 900, light, fresh judge account per app. Driver: `e2e/support/video-rehearsal.mjs`. All servers stopped afterwards; the owner's 8001/8002 and `wk_dev_*` were never touched.

**Live (no code), checked with `e2e/support/video-rehearsal-live.mjs`.** Landing, `/about` and `/judge/login` return 200 on both CloudFront URLs; no request goes to any host but the app's own. Screenshots: `live-*-landing.png`, `live-*-about.png`. The signed-out landing page of both apps is the marketing page, not `/console`; the script's "redirects a signed-in judge to /console" is correct. Everything past the sign-in form is UNVERIFIED live.

| Shot | Result | Where | Evidence |
|---|---|---|---|
| B1 console + Break It drawer | PASS | local sandbox | B1.png |
| B2 Duplicate webhook (₦310,000 / ₦155,000, "duplicate, ignored") | PASS | local sandbox | B2.png |
| B3 Price changed (₦154,000 / ₦0, `payload`) | PASS | local sandbox | B3.png |
| B4 Payout swapped, WaybillSafe (₦155,000 / ₦0, `payout_account`) | PASS | local sandbox | B4.png |
| W1 create deal (form total ₦155,000 before click) | PASS | local sandbox | W1.png |
| W2 buyer pays into hold | PASS | local sandbox | W2.png |
| W3 record dispatch | PASS after script fix (needs photo, sealed, phone) | local sandbox | W3.png |
| W4 log arrival at Kawo | PASS | local sandbox | W4.png |
| W5 show codes | PASS (codes shown in the cards and the "Buyer's codes" bar; values not written down here; W5.png deleted because it showed them) | local sandbox | none |
| W6 release with keypad, ledger tape | PASS (state `completed_released`, payout 14,775,000 + 500,000 + fee 225,000 kobo) | local sandbox | W6.png |
| I1 ask the agent (₦187,000 draft) | PASS (mock agent, not the real model) | local sandbox | I1.png |
| I2 approve exact order | PASS after script fix (approval is on the order page, via **Open the order**) | local sandbox | I2.png |
| I3 payout swap blocked (₦187,000 / ₦0, `payout_account`) | PASS | local sandbox | I3.png |
| I4 Connect your own AI, token, Kiro snippet | PASS for the drawer. The Kiro cut-in and the AI activity count after a real call are NOT rehearsed (needs Kiro with the token); UNVERIFIED | local sandbox | none (I4.png deleted: it showed a token) |
| K1 to K3 files | PASS: every file in the Kiro table exists; `php .kiro/hooks/tests/run.php` printed "All hook checks passed" | repo | n/a |
| C1 `/about` honesty text | PASS (local and live) | local + live (no code) | C1-waybill.png, live-*-about.png |

Script fixes made in `docs/demo-script.md`: W3 (photo, sealed box, phone are required), W5 (where the codes show), I2 (the approval is on the order page, not the Farmer tab).

Visible issues for the builder (not blockers for the script):
1. WaybillSafe console, Deal state card: after release the transition list ("release arrived -> completed_released") is cut off by the card's bottom edge (W6.png). Fault: the console deal-state card in `packages/warden-kobo/resources/views/livewire/console.blade.php` and its CSS. Frame the shot so the Ledger tape, not that card, carries the ending, or fix the card.
2. InputRun `/chat` (I1.png): the user's message bubble touches the line above it ("It drafts an order ... the agent cannot."). Fault: the chat view in `input-run/resources/views/livewire/` and its CSS.
3. W3: tapping **Record dispatch** within about 2 s of choosing the photo shows "The photo field is required." Wait for "Chosen: ..." plus a moment before clicking. Fault (minor): the upload is not awaited before submit.
4. I4.png showed a throwaway token and was deleted; W5.png showed codes and was deleted too. The other PNGs are git-ignored.

Not run: the real-model reply speed for I1, the two-day stopwatch rehearsal, and the live signed-in path (needs the access code).

## Defect status (25 Nov 2026)

| # | Defect | Status | Evidence |
|---|---|---|---|
| 1 | Console Deal state card clips the last transition | Already fixed, no code change. A full release flow (create, fund, dispatch, arrive, release) shows all 3 transitions whole, with no scroll inside the list, at 1440, 1024, 390 and 360 px. Guard test added. | `e2e/specs/rehearsal-waybill-safe.spec.ts` |
| 2 | InputRun `/chat` user bubble touches the line above | Fixed: `.ir-chat-cols` had no row gap from 768 px up; added `row-gap: var(--ir-s5)` in `input-run/resources/css/app.css` (built CSS regenerated). Red at 1440 and 1024 (gap 0), green at all four widths. | `e2e/specs/rehearsal-input-run.spec.ts` |
| 3 | WaybillSafe Record dispatch submits before the photo upload ends | Fixed: the button is disabled while the `photo` upload runs, with a status line (`dispatch-proof.blade.php`). Red first: button enabled during a held 2.5 s upload. | `e2e/specs/rehearsal-waybill-safe.spec.ts` |
