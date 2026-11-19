# Implementation Plan: Edge landing and warm-up

Implements `requirements.md` (EDGE-R1 to R7) per `design.md` (sections cited as §n; properties EP1 to EP7). Every behaviour task is red first on PostgreSQL: write the named test, watch it fail, then implement. Tests live in `packages/warden-kobo/tests/` unless a task says an app. No base spec, steering or hook file is edited.

## Tasks

## E1. Server

- [x] E1.1 Edge cache middleware and `GET /health/warm`. Red first: `tests/Feature/EdgeWarmTest.php` ("warm runs only select 1", "warm returns 204 with s-maxage=120", "warm sets no cookie", "EdgeCache sets exactly the given Cache-Control"). (EDGE-R2.1, R2.2, §1, EP3, EP4)
- [x] E1.2 Static landing in both apps: no `web` group, no CSRF, no role redirect. Red first: `waybill-safe/tests/Feature/EdgeLandingTest.php` and `input-run/tests/Feature/EdgeLandingTest.php` ("zero DB queries on /", "no Set-Cookie on /", "Cache-Control is public, s-maxage=300, stale-while-revalidate=86400", "same bytes for guest, member and judge", "no csrf token in the page"). (EDGE-R1.1 to R1.3, R7.1, R7.4, §1, EP1 to EP3)
- [x] E1.3 Sign-up and sandbox links on the landing carry `data-warm`; both pages stay static. Red first: `tests/Feature/EdgeWarmLinksTest.php` in each app ("sign-up and sandbox links carry data-warm"). (EDGE-R3.2, §3)
- [x] E1.4 Cookie sessions in config and env: `SESSION_DRIVER=cookie`, `SESSION_ENCRYPT=true`, `CACHE_STORE=database` in both `serverless.yml`, `.env.example` and the e2e config. Red first: `tests/Arch/EdgeSessionConfigTest.php` in each app ("production template sets cookie and encrypt", "cache store stays database", "session cookie is encrypted"). (EDGE-R4.1, §4)
- [x] E1.5 Flows under the cookie driver. Red first: `tests/Feature/CookieSessionFlowTest.php` in each app ("sign-up, sign-in and judge access work", "the cookie stays under 4 KB with the Break It rig armed", "the buyer flow in WaybillSafe and the farmer flow in InputRun complete"). (EDGE-R4.2, R4.3, §4, EP6)

## E2. Script and browser

- [x] E2.1 `warm.js` and its layout tags on guest pages. Red first: `tests/Arch/WarmScriptTest.php` ("no absolute URL", "uses keepalive and credentials omit", "layout loads it async from the app's own origin", "no inline script on guest pages", "CSP is unchanged"). (EDGE-R3.1, R3.2, §3, EP5)
- [x] E2.2 e2e under the cookie driver: `tests/e2e/edge-cookie.spec.ts` in each app ("sign-up, sign-in, buyer or farmer flow, Break It and the heist pass with SESSION_DRIVER=cookie", "warm.js fires on load and on pointerenter of the sign-up link", "a failed warm call shows no error"). (EDGE-R3.2, R4.3, EP6)

## E3. Template and measurement

- [x] E3.1 Two cache behaviours (`/`, `/health/warm`) on the existing `Cdn` of each `serverless.yml`, managed policy only. Red first: `tests/Arch/EdgeTemplateTest.php` in each app ("both paths use CachingOptimized and no cookies", "no new resource type, no new schedule, no provisioned concurrency", "R28.6 lint still passes", "every other path keeps CachingDisabled"). Render with `bin/deploy --app all --render` and quote "Lint of the rendered template: clean." (EDGE-R1.4, R2.2, R5.1, R5.2, §2, §5, EP7)
- [x] E3.2 Deploy to the existing stacks (owner authorised). Deployer rules: existing stacks only, no new resource type, delete or empty nothing; STOP and report the exact command if a step would; BLOCKED with the exact owner command if credentials are missing. Check: `aws cloudformation describe-stack-events` shows only update of `Cdn` and the two functions. (EDGE-R5.2, R5.3)
- [x] E3.3 Measure and record. Write `bin/measure-edge` (curl only), run it on both apps, add the AFTER (edge) table to `docs/notes/cold-start.md`: two `x-cache: Hit from cloudfront` requests with TTFB, then idle 6 minutes, landing load, 20 s, timed `GET /judge/login`; state plainly whether the Aurora wake is hidden and whether the 200 ms target held. Red first: `tests/Arch/MeasureEdgeScriptTest.php` ("script only runs curl and sleep", "script sends no cookie and no code"). (EDGE-R1.5, R6, R7, §6)
- [x] E3.4 Full verification: `composer test` in the package and both apps, Playwright specs under the cookie driver, `php .kiro/hooks/tests/run.php`, then a devlog `[live]` entry. (EDGE-R1 to R7)

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["E1.1", "E1.4"] },
    { "id": 1, "tasks": ["E1.2", "E1.3", "E1.5", "E2.1"] },
    { "id": 2, "tasks": ["E2.2", "E3.1"] },
    { "id": 3, "tasks": ["E3.2"] },
    { "id": 4, "tasks": ["E3.3"] },
    { "id": 5, "tasks": ["E3.4"] }
  ]
}
```

## Notes

- Time comes from the Clock only. The measure script reads wall time through `curl` only and is not product code.
- Cut order if short: E2.2 warm-link e2e, never E1.2 or E3.1.
