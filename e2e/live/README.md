# Live checks

Run against a deployed app, from `e2e/`:
`WK_LIVE_URL=<cloudfront> WK_LIVE_APP=<waybill-safe|input-run> WK_LIVE_CODE=<access code> npx playwright test -c playwright.live.config.ts`

Specs for one app only (`waybill-*.live.ts`, `waking-waybill`, `input-run`, `waking`) skip when `WK_LIVE_APP` names the other app. The InputRun staff order skips unless `WK_LIVE_MILL_PHONE`, `WK_LIVE_MILL_PASSWORD`, `WK_LIVE_HAULAGE_PHONE` and `WK_LIVE_HAULAGE_PASSWORD` are set (see Staff logins).

## Judge accounts

A normal run reuses one fixed judge per app, so it creates none once that judge exists. The per-app judge cap is never used up by checks.

- `WK_LIVE_JUDGE_NAME`: the fixed judge's name, default `Live checks`.
- `WK_LIVE_JUDGE_PASSWORD`: its password, default `live-check-password-1`.
- `WK_LIVE_CODE`: the judge access code. Needed only for the one-time sign-up when the fixed judge does not exist yet.

`judgeSession(page)` in `support.ts` signs in at `/judge/login` and signs up once if that fails. The specs draft their own deals and orders (MCP or the agent) in that workspace, so they do not depend on the seeded sample deal.

Each sign-up POST prints `LIVE signup-post`; count them with `grep -c 'LIVE signup-post'` on the run output. A run after the first prints none.

## Member accounts

A normal run reuses one fixed member per role and app and makes no member sign-up POST once they exist. `memberSession(page, role)` in `support.ts` signs in at `/sign-in`; only if that fails does it sign up once and verify through the member's in-app inbox. Specs that need a fresh deal make a new deal between the fixed members, never a new member.

- `WK_LIVE_<ROLE>_PHONE`: ROLE is `VENDOR`, `DRIVER`, `BUYER`, `LATE` (WaybillSafe) or `FARMER` (InputRun). Defaults `08031100001` to `08031100005`.
- `WK_LIVE_<ROLE>_NAME`: defaults `Live Vendor`, `Live Driver`, `Live Buyer`, `Live Latecomer`, `Live Farmer`.
- `WK_LIVE_MEMBER_PASSWORD`: the fixed members' password, default `live-member-password-1`.

Member sign-up is a Livewire form, so its submit is a POST to `/livewire-<hash>/update` carrying the `wk-sign-up` component; each one (and any plain POST to `/sign-up`) prints `LIVE signup-post member`, so the same `grep -c 'LIVE signup-post'` counts judges and members. `waybill-sweep.live.ts` (PHASE=1/2/3) still makes its own members and is a manual check, not part of the normal run.

## Staff logins

The owner-created sample staff are read from the environment, never from the repo. Skip reason is printed when they are unset.

- `WK_LIVE_MILL_PHONE`, `WK_LIVE_MILL_PASSWORD`: the Kano Feed Mill staff account.
- `WK_LIVE_HAULAGE_PHONE`, `WK_LIVE_HAULAGE_PASSWORD`: the Haulage Truck Driver account.

Take the values from `.secrets/judge-access.md` (private, untracked). Do not write them anywhere else.

## Sign-up specs on purpose

`signup-measure.live.ts` checks sign-up itself and creates a new judge each time. It is skipped unless `WK_LIVE_SIGNUP=1`:

`WK_LIVE_SIGNUP=1 npx playwright test -c playwright.live.config.ts signup-measure`

Member sign-up itself is covered by the local member specs; the live checks do not sign up members unless the fixed member does not exist yet.

## Start over on a reused workspace

There is no workspace reset, and the console's "New deal" and "New order" buttons only open the create screen. `startOver(page)` opens the console and uses the Time Machine (+72h twice). The sweeper then refunds held deals past their dispatch deadline and expires open drafts, so leftovers from earlier runs stop counting against the judge's limit of 3 live deals. `waybill-safe`, `waking-waybill`, `heist-ui` and `inapp-v2` call it first. Specs that read history (the agent chat, the Break It Board) wait for one more entry than before, not for the first one.

## Fixed: the InputRun console 404

The judge console used to return 404 when the workspace's newest order had no deal (a cancelled or expired draft), and every run after the first `input-run.live.ts` then failed `edge-check`, `heist-ui` and `inapp-v2`. The package Console now shows "This order was cancelled" or "This draft expired" instead; the live runs of 21 Nov pass with the fixed judge.
