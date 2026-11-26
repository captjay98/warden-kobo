# Lane m2b (GLM): quote bot, WhatsApp webhook, REST API v1

Read `docs/mai-gida/briefs/_common.md` first, then these exact sections of `.kiro/specs/mai-gida/`:
- requirements.md: MG-R8 (quote bot part), MG-R9, MG-R10, MG-R13
- design.md: §7 (WhatsApp part), §8 (routes, envelope, error codes), §9
- tasks.md: M2.1, M2.3

Worktree `.worktrees/m2b`, branch `mg/m2b` (off `build` after Batch 1 merged). Dev DB `wk_lane_m2b`, test DB `wk_lane_m2b_test`.

## Tasks (in order, one commit each)
- M2.1 `QuoteParserInterface` (invisible AI + deterministic Nigerian Pidgin/English regex fallback), `QuoteCheckService`, `POST /api/v1/webhooks/whatsapp`. Red first: `tests/Feature/QuoteBotTest.php` with the three names in tasks.md.
- M2.3 `/api/v1/*` covering auth, OTP, verifications, listings, quotes, lettings, checkout, handover, disputes, receipts, inbox, settings. Thin controllers: FormRequest -> Service -> API Resource. Red first: `tests/Feature/ApiV1ContractTest.php` with the four names in tasks.md.

## Notes
- The services from lanes m1a, m1b and m2a exist on `build` when M2.3 starts; call them, do not reimplement. Lane m2a (handover) may merge during your work: merge `mg/m2a` into `mg/m2b` before the handover and dispute routes.
- A non-party gets 404. Money in requests is an integer count of kobo only (no float). No code, token or secret in any response or log.
- Quote savings are exact kobo.

## Verify before `complete`
- `QuoteBotTest` and `ApiV1ContractTest` pass with the exact names from tasks.md.
- `cd mai-gida && DB_DATABASE=wk_lane_m2b_test composer test` is green, `SkeletonBoundaryArchTest` included.
