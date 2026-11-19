---
name: browser-qa-matrix
description: Run the Warden + Kobo UI gate in a real browser at 1440, 1024, 390 and 360 px (InputRun also dark), with the Orca embedded browser or Playwright, and record evidence per screen. Use for any view or CSS change, before a deploy that changes a view, and for the 10A/11A/12A/14.3 style checks.
---

# Browser QA matrix

Own servers only: `WK_E2E_PREFIX`, `WK_E2E_PORT`, `WK_E2E_AGENT_PORT` from the brief. Never the owner's servers on 8001 and 8002, never `wk_dev_*` databases.

## Two ways to look

1. Orca embedded browser (preferred for looking). Load the `orca-cli` skill first. Switch to your tab with `orca tab switch --index N`, set the width with `orca viewport --width W --height H`, then navigate, screenshot and read the page. Use it for the visual pass and the mock comparison.
2. Playwright (preferred for repeatable checks): `cd e2e && npx playwright test <spec>` and the Playwright MCP tools. Use it for axe, keyboard order, overflow and target size.

Orca shows what a person sees; Playwright proves it repeatably. A gate needs both. A screen checked only by test is listed under CHECKED BY TEST ONLY.

## Matrix

| Width x height | Theme | Apps |
| --- | --- | --- |
| 1440 x 900 | light | both |
| 1024 x 768 | light | both |
| 390 x 844 | light | both |
| 360 x 800 | light | both |
| 390 x 844 | dark | InputRun |

## Checks per screen

axe WCAG A and AA with zero violations · no horizontal scroll · every control 44x44 or larger except inline links · header on one row and not cut off · no line sliced by a card edge · no overlap when a drawer opens · status never by colour alone · no request to a host other than the app and its own bucket · keyboard-only pass with a visible focus ring · side by side with `docs/ui/mocks/` (the mock wins on values).

## Evidence

Screenshots: `docs/ui/shots/<app>/<screen>-<width>[-dark].png` (PNG is gitignored; the table is the evidence). Logs: `docs/notes/walkthrough-log/` (local, gitignored). One table row per screen and width: PASS or FAIL, path. Anything you could not run is UNVERIFIED with the reason, never a pass.

## Never

Fix app code (that is `builder`), touch another run's ports, or tick a gate task (`auditor` checks, `spec-keeper` ticks).
