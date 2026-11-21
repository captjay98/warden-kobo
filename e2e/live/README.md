# Live checks

Run against a deployed app, from `e2e/`:
`WK_LIVE_URL=<cloudfront> WK_LIVE_APP=<waybill-safe|input-run> WK_LIVE_CODE=<access code> npx playwright test -c playwright.live.config.ts`

Specs for one app only (`waybill-*.live.ts`, `waking-waybill`, `input-run`, `waking`) skip when `WK_LIVE_APP` names the other app. The InputRun staff order skips unless `WK_LIVE_MILL_PASSWORD` and `WK_LIVE_HAULAGE_PASSWORD` are set.

## Judge accounts

A normal run reuses one fixed judge per app, so it creates none once that judge exists. The per-app judge cap is never used up by checks.

- `WK_LIVE_JUDGE_NAME`: the fixed judge's name, default `Live checks`.
- `WK_LIVE_JUDGE_PASSWORD`: its password, default `live-check-password-1`.
- `WK_LIVE_CODE`: the judge access code. Needed only for the one-time sign-up when the fixed judge does not exist yet.

`judgeSession(page)` in `support.ts` signs in at `/judge/login` and signs up once if that fails. The specs draft their own deals and orders (MCP or the agent) in that workspace, so they do not depend on the seeded sample deal.

Each sign-up POST prints `LIVE signup-post`; count them with `grep -c 'LIVE signup-post'` on the run output. A run after the first prints none.

## Sign-up specs on purpose

`signup-measure.live.ts` checks sign-up itself and creates a new judge each time. It is skipped unless `WK_LIVE_SIGNUP=1`:

`WK_LIVE_SIGNUP=1 npx playwright test -c playwright.live.config.ts signup-measure`

## Start over on a reused workspace

There is no workspace reset, and the console's "New deal" and "New order" buttons only open the create screen. `startOver(page)` opens the console and uses the Time Machine (+72h twice). The sweeper then refunds held deals past their dispatch deadline and expires open drafts, so leftovers from earlier runs stop counting against the judge's limit of 3 live deals. `waybill-safe`, `waking-waybill`, `heist-ui` and `inapp-v2` call it first. Specs that read history (the agent chat, the Break It Board) wait for one more entry than before, not for the first one.

## Known issue, fixed in app

InputRun: the judge console returns 404 when the workspace's newest order has no deal (a cancelled or expired draft). The buyer pane falls back to `App\Livewire\OrderTracking`, whose `mount()` calls `abort_if($deal === null, 404)`, and that fails the whole `/console` page. A real judge sees it too. The checks do not work around it.

Repro on the live InputRun:

1. Sign in as a judge (`/judge/login`).
2. Draft an order and cancel it: through MCP `draft_order` then `cancel_draft` (as `input-run.live.ts` does at its end), or let a draft expire with the Time Machine.
3. Open `/console`: 404 Not Found. `/chat` still answers 200.

With the fixed live-check judge, every run after the first `input-run.live.ts` hits it: `edge-check`, `heist-ui` and `inapp-v2` time out on the Break It button. Rerun the InputRun set after the console fix is deployed.
