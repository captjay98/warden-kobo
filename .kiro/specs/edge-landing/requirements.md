# Requirements: Edge landing and warm-up

Extends R28 of `.kiro/specs/warden-kobo/` (not edited). Source: `docs/notes/cold-start.md` option F and FOLLOW-UP. IDs `EDGE-R<n>.<m>` are stable; never renumber. Applies to both apps.

## Glossary

- **Landing**: `GET /` of an app. **Hit**: CloudFront answers without calling the origin. **Guest pages**: landing, judge access, member sign-in, member sign-up.

## EDGE-R1. Landing from the edge

1.1 THE landing route SHALL have no session, cookie or CSRF middleware, and SHALL run zero database queries.
1.2 THE landing response SHALL carry `Cache-Control: public, s-maxage=300, stale-while-revalidate=86400` and no `Set-Cookie`.
1.3 THE landing SHALL be identical for every visitor: no per-user element, no CSRF token, no redirect by role.
1.4 THE CloudFront behaviour for path `/` SHALL use a cache policy that forwards no cookies and keys on no query string.
1.5 ON a hit, THE landing SHOULD answer in under 200 ms; THE figure SHALL be measured (EDGE-R6), never claimed beforehand.

## EDGE-R2. Warm endpoint

2.1 `GET /health/warm` SHALL have no session or cookie middleware, run `SELECT 1` and nothing else, and return 204.
2.2 IT SHALL send `Cache-Control: public, s-maxage=120`, and its CloudFront behaviour SHALL cache with no cookies forwarded, so the edge reaches Aurora at most once per 120 s per edge location.

## EDGE-R3. Warm-up script

3.1 A same-origin script SHALL call `/health/warm` with `fetch` and `keepalive`, loaded `async`, with no inline code and no third-party host (R19.9, R28.4).
3.2 IT SHALL fire on page load and on `pointerenter` or `touchstart` of the sign-up and sandbox links, and SHALL ignore a failed call.

## EDGE-R4. Cookie sessions on guest pages

4.1 THE apps SHALL run `SESSION_DRIVER=cookie` and `SESSION_ENCRYPT=true`; `CACHE_STORE` SHALL stay `database` for rate limiters and locks.
4.2 THE cookie session SHALL carry only the auth id, CSRF token, flashes, currency toggle and Break It rig; no other state SHALL move into it.
4.3 EVERY existing flow SHALL pass unchanged under the cookie driver: sign-up, sign-in, judge access, the buyer and farmer flows, Break It and the heist.

## EDGE-R5. Limits (nothing else changes)

5.1 R28.6 and its lint rule SHALL stay untouched: no EventBridge ping, no provisioned concurrency, no kept-awake Aurora.
5.2 THE deploy SHALL change only the cache behaviours of each existing distribution in `serverless.yml`, using existing stacks and no new resource type; THE owner authorises that change (19 Nov 2026).
5.3 THE deployer SHALL never delete or empty anything; IF a step would, IT SHALL stop and report the exact command; IF credentials are missing, IT SHALL report BLOCKED with the exact owner command.

## EDGE-R6. Measure and record

6.1 BEFORE numbers SHALL be those in `docs/notes/cold-start.md`.
6.2 AFTER, FOR each app, THE record SHALL hold: two requests to `/` showing `x-cache: Hit from cloudfront` and TTFB; then, after 6 idle minutes, a landing load, a 20 s wait, and the timed `GET /judge/login` (no code needed).
6.3 IF the Aurora wake is not hidden, THE record SHALL say so.

## EDGE-R7. Risks (recorded, accepted)

7.1 THE landing must stay static; a per-user element or CSRF token breaks the cache or leaks.
7.2 Keep-awake cost is bounded by the 120 s TTL: about USD 44 a month at most while traffic is constant.
7.3 A deep link straight to sign-in skips the landing; the "Waking up the database" line stays the backstop.
7.4 A signed-in visitor now sees the landing at `/`; they reach My deals or the console by link.

## Traceability

| requirement | design | tasks |
|---|---|---|
| EDGE-R1 | 1, 2 | E1.1, E1.2, E3.1 |
| EDGE-R2 | 1, 2 | E1.3, E3.1 |
| EDGE-R3 | 3 | E2.1 |
| EDGE-R4 | 4 | E1.4, E1.5, E2.2 |
| EDGE-R5 | 5 | E3.1, E3.2 |
| EDGE-R6 | 6 | E3.3 |
| EDGE-R7 | 7 | E1.2, E3.3 |

## Change record

| date | what | why | who |
|---|---|---|---|
| 19 Nov 2026 | Spec created; extends R28; R28.6 unchanged | Cold-start follow-up (option F) | owner |
