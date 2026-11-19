---
name: "heist-edge-and-planned-shapes"
description: "Use the package's heist (fee at the door), the MCP 401 for an unknown token, and the edge-landing pattern; and know which MaiGida shapes (reject with no carrier leg, state rule packs) are PLANNED and not yet in the package. Use when adding a heist to an app, a static landing, or when designing a rent or agent-paid flow."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Heist, MCP 401, edge landing, and planned shapes

Sections 1 to 3 are built in the package. Section 4 is PLANNED: do not call or invent any API for it.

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

## 4. PLANNED, not in the package yet (MaiGida, yearly rent through an agent)

Source: `docs/next-apps-plan.md` section 2. Roles: tenant = buyer, landlord = seller, agent = carrier. These are plans. Check the package source before relying on any of them. If one is needed, amend the spec first (R6.1, `docs/spec-issues.md`), then write the tests, then the code.

- **PLANNED: reject with no carrier leg.** Planned: on a reject at key handover the tenant gets everything back and the agent gets nothing. The carrier leg is paid on release only (landlord and agent in one capture). Reason: the agent may be the one who misdescribed the house, so paying on a reject would reward fake listings. It needs a check that the payout plan allows a carrier leg on release only, possibly new `TransitionTable` rows, and a property test that a rejected letting never pays the agent. Until it is built, do not assume it.
- **PLANNED: state rule packs as live conditions.** A pack (Kaduna, FCT Abuja, a Lagos reference, any other state) would be a `LiveCondition` (section 5 of `build-an-app-on-warden-kobo`) that re-reads the agency fee and refused fee lines at the moment of payment. Each rule carries a source and a status shown on screen: `law`, `proposed` or `platform rule`. Copy must match the status: "over the 10% rule for Kaduna (platform rule)", never "illegal" unless the pack says law. The packs and their sources are not verified yet.
- Also planned for MaiGida: one active letting per property per period (a live condition), and rent paid only to the landlord's own confirmed payout account.
