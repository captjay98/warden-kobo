# Design: Edge landing and warm-up

Implements `requirements.md`. No base spec file is edited.

## 1. Routes

| route | where | middleware | response |
|---|---|---|---|
| `GET /` | each app's `routes/web.php` (replaces the role redirect) | none (no `web` group) | static `home` view, `Cache-Control: public, s-maxage=300, stale-while-revalidate=86400` |
| `GET /health/warm` | package `routes/demo.php` | none | `DB::select('select 1')`, 204, `Cache-Control: public, s-maxage=120` |

The `home` view must not use `@csrf`, `auth()`, `session()` or any component that does. Cache-Control is set by a small package middleware `EdgeCache(sMaxAge, swr)` so one test covers both routes.

## 2. CloudFront (existing `Cdn` in each `serverless.yml`)

Add two entries to `CacheBehaviors`, origin `web`, `GET, HEAD` only, `ViewerProtocolPolicy: https-only`, the existing `ForwardHostFunction`:

- `PathPattern: /` and `PathPattern: /health/warm`: managed cache policy `CachingOptimized` (`658327ea-f89d-4fab-a63d-7e88639e58f6`: no cookies, no headers, no query strings in the key, honours the origin's `s-maxage`) and the existing origin request policy `AllViewerExceptHostHeader`.

A managed policy is used because a custom `AWS::CloudFront::CachePolicy` would be a new resource type (EDGE-R5.2). Cookies the viewer sends are not in the cache key; the origin ignores them on these routes. `/judge/login` and every other path keep `CachingDisabled`.

## 3. Script

`public/js/warm.js` in the package assets, copied to each app's `public/js` (served from the assets bucket, same origin). It sends `fetch('/health/warm', {keepalive: true, credentials: 'omit'})` and swallows errors, once on `DOMContentLoaded` and once (debounced, 60 s) on `pointerenter` or `touchstart` of `[data-warm]` links. Layouts add `<script src="/js/warm.js" async>` on guest pages and `data-warm` on the sign-up and sandbox links. No inline code, so the CSP is unchanged.

## 4. Sessions

`serverless.yml` `provider.environment`: `SESSION_DRIVER: cookie`, `SESSION_ENCRYPT: 'true'`; `CACHE_STORE: database` unchanged. `.env.example` and test config follow. The cookie is `SESSION_SECURE_COOKIE=true`, as now. Cookie size must stay under 4 KB (Break It rig holds ids only). Livewire does not need database sessions.

## 5. Limits

`ServerlessLint` is not touched; the lint test for R28.6 must stay green. No new resource: the template diff shows only two behaviours and two environment values per app.

## 6. Measurement

Script `bin/measure-edge` (read-only `curl -w`): two requests to `/`, then idle 6 min, one landing load, 20 s, then `curl` of `/judge/login`. Output goes to `docs/notes/cold-start.md` under AFTER (edge). Cache hit proof is the `x-cache` header.

## 7. Correctness properties

Each is one test.

- **EP1 Landing is database-free**: `GET /` fires zero `DB::listen` events. (EDGE-R1.1)
- **EP2 Landing is cookie-free**: no `Set-Cookie`, and the same bytes for a guest, a member and a judge. (EDGE-R1.2, R1.3)
- **EP3 Headers exact**: `/` and `/health/warm` carry exactly their Cache-Control values. (EDGE-R1.2, R2.2)
- **EP4 Warm touches nothing else**: `/health/warm` runs exactly one query, `select 1`, returns 204, sets no cookie. (EDGE-R2.1)
- **EP5 Script is safe**: `warm.js` contains no absolute URL, uses `keepalive`; layouts load it `async` with no inline script. (EDGE-R3)
- **EP6 Flows are driver-independent**: sign-up, sign-in, judge access, buyer, farmer, Break It and heist pass with `SESSION_DRIVER=cookie`. (EDGE-R4.3)
- **EP7 Template is lean**: the rendered template has no new resource type, no new schedule and no `ProvisionedConcurrencyConfig`; the R28.6 lint test passes. (EDGE-R5)

## 8. Risks

As EDGE-R7. Rollback is removing the two behaviours; nothing is deleted.
