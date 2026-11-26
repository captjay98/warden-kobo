---
name: "heist-edge-and-planned-shapes"
description: "Use the package's heist (fee at the door), the MCP 401 for an unknown token, and the edge-landing pattern; and know the MaiGida shapes: reject with no carrier leg (BUILT, Row 18), landlord and double-letting conditions (app patterns), state rule packs (PLANNED). Use when adding a heist to an app, a static landing, or when designing a rent or agent-paid flow."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Heist, MCP 401, edge landing, and planned shapes

Sections 1 to 3 are built in the package. Section 4: Row 18 is built; condition patterns live in the app; state rule packs are still planned, so do not invent a package API for them.

## 1. Heist (built): `WardenKobo\Heist`

Break It is a heist: the judge plays the thief against one funded vault, beside a naive wallet holding the same kobo. Every move is real (real requests, real rows). The board records what was tried, Warden's reply, ledger rows written and the balance.

- `Heist::moves()` holds nine moves: DuplicateWebhook, DoubleRelease, PriceChanged, AccountSwapped, GuessCode, TimeTravel, EditPayload, FeeAtDoor, HostileAgent. `Heist::run($rig, $move, $input)` runs one and writes one board line.
- **Fee at the door** (`Moves\FeeAtDoor`, input `kind` = `fee` or `amount`, `minor` = whole kobo): after approval the stored draft terms are raised, then the real release runs on the old approval. Warden refuses with `WardenTamperException` (or the payout plan refuses if it outgrew the hold) and no ledger row is written. The naive wallet pays the raised amount.
- There is no revise-after-approval. The only path is a new draft the buyer approves or declines. `Heist::feeDoor()` returns that sentence (`FeeAtDoor::PATH`), the app's new-draft URL and the fee line label.
- The app supplies only words and data through `BreakItAdapter`: `fundedDemoDeal()`, `swapPayeeAccount()`, `newDraftUrl()`, `feeLine()`, `vaultLine()`. The Heist classes know no app words. Do not copy heist logic into an app.
- `GET /wk/heist-total` serves one aggregate counter (two integers, no session, never cached). It holds no workspace data, so judge isolation holds.

## 2. MCP: an unknown token is a 401 (built)

Use `WardenKobo\Mcp\Http\Pipeline::for('mcp:your-ability')` as the route middleware. It runs `UnknownTokenRefused` just before `auth:sanctum`. Without it, an unknown or revoked bearer token on a request with no JSON `Accept` header made Laravel redirect to a `login` route the MCP door does not have, a 500. The middleware marks the request as wanting JSON, so the failure is a plain 401. Clients that already send `application/json` are untouched. Do not build your own middleware list for an MCP route, and test that a bad token returns 401, not 500.

## 3. Edge landing (built)

A cold start must not block the first page.

- Landing `GET /`: `Route::view('/', 'home')->withoutMiddleware('web')->middleware(EdgeCache::class.':300,86400')`. No `web` group, so no session, cookie or CSRF. The view must not use `@csrf`, `auth()` or `session()`, must be the same bytes for everyone, and must not touch the database.
- `WardenKobo\Http\Middleware\EdgeCache` takes `sMaxAge[,swr]` and sets `Cache-Control: public, s-maxage=...`. The package route `GET /health/warm` uses `EdgeCache::class.':120'`: one `select 1`, 204, no cookie.
- `warm.js` (package `resources/js`, served from the app's own origin, no inline script, no absolute URL) calls `/health/warm` with `keepalive` on load and on pointer or touch of `[data-warm]` links. Put `data-warm` on the sign-up and sandbox links.
- Serverless config sessions: `SESSION_DRIVER=cookie`, `SESSION_ENCRYPT=true`. Keep the cookie under 4 KB (store ids only).
- CloudFront: two extra cache behaviours (`/` and `/health/warm`, GET and HEAD) using the managed `CachingOptimized` policy. Every other path stays `CachingDisabled`.

## 4. BUILT for MaiGida (Row 18) and app-level condition patterns

- **BUILT: reject with no carrier leg (`reject_no_return`).** `EscrowEvent::RejectNoReturn` takes a deal from `arrived` to `DealState::CompletedRejectedRefunded` (terminal; actors `carrier` and `buyer`). `PayoutPlanner` maps it to `refundAll`: 100% of item + carrier fee back to the buyer, nothing to carrier, seller or platform. The table now has 18 rows (R6.1 amended, `docs/notes/spec-issues.md`); property test MGP1 proves it. Package vocabulary stays neutral. Use `reject_parcel` when a return leg is wanted.
- **Pattern: `LandlordApprovalCondition` and `PropertyDoubleLettingCondition` (app-level, MaiGida).** Both are `LiveCondition`s (section 5 of `build-an-app-on-warden-kobo`) that live in the app, never the package, and are re-read at commit time through `Warden::execute()`:
  - `LandlordApprovalCondition`: the seller-role party has approved this exact letting (set through `PartyGate`) and the rent is paid only to that party's confirmed payout account. A missing approval or an unconfirmed account blocks payment.
  - `PropertyDoubleLettingCondition`: one active letting per property per period; a second funded letting for the same property and period is refused. Cancel or `reject_no_return` frees the property again.
- **PLANNED: state rule packs.** `StateRulePackCondition` (agency fee and refused fee lines per state, each rule with a source and a status `law`, `proposed` or `platform rule`) lives in the app (MaiGida M1.1/M1.4) and is not in the package. Copy must match the status; never say "illegal" unless the pack says law.
