# MaiGida: what is left (27 Nov 2026)

Status: 22 of 23 spec tasks ticked. Everything below is what stands between this and "done". Nothing is pushed.
Last verified: 85 Pest, `flutter analyze` clean, 45 Flutter tests, hook suite, 6 Playwright tests (full letting through the real Flutter Web app + 5-test matrix). Commit `0271944`.

## 1. Needs the owner (blocked on a decision)

- **M4.3 deploy** (the only unticked task): AWS Cost Explorer check, `bin/deploy --app mai-gida --with osls` on the existing Aurora cluster, then a live Playwright pass (`/app/` loads, API calls go to the same origin, no console errors, a photo uploads and shows). Not run. Needs your go-ahead; confirm cost and target first.
- **Web sign-in is kept in memory**, so reloading the page signs the member out. Choose: keep (simple, safe) or persist the token (convenient, needs a storage and expiry decision).
- **Reject code is entered by the agent, not the tenant** (spec MG-R7.3 says either). The package lets only the carrier enter codes (R22.11). Change R22.11 first if the tenant must be able to enter it. Recorded in `docs/notes/spec-issues.md`.
- **Drop leftover databases** `wk_lane_*` and `wk_lane_review*` (the shell guard blocks the agent from `dropdb`). Also remove the lane branches `mg/m1a` to `mg/m3c` if no longer wanted.
- **Repair the shared `~/.gradle` cache**: it lost the Kotlin build-tools jars in the disk-full crash. Builds only work with `GRADLE_USER_HOME=/tmp/mg-gradle-home` (about 6 GB, fresh download).

## 2. Not built (spec says it, code does not)

- **Live provider adapters have never been called**: Paystack (virtual account and webhook), VTpass (meter), NIN/NUBAN check, WhatsApp Cloud API, LLM quote parser. Only sandbox drivers are proven. Credentials and real response shapes are needed. WhatsApp also needs `WHATSAPP_APP_SECRET` and `WHATSAPP_VERIFY_TOKEN` set; production refuses unsigned calls without the secret.
- **Real money custody**: out of scope by design. Holding customer funds needs a CBN-licensed bank or trustee partner (stated on `/about`).
- **Live SMS**: simulated. The phone check proves nothing about who owns a number until a real SMS provider replaces `SimulatedSmsGateway`.
- **`/l/{token}` handles never expire or revoke**, and resolving one scans the newest 500 rows, so an old handle stops opening.
- **Property proof is the landlord's latest verified one**, not chosen per listing.
- **Dispute summary and en/ha/pcm deed highlights are rebuilt in Dart**; the server has them but no API route exposes them (the design's route list omits them). Two copies can drift.

## 3. Built but not fully verified

- **Mock comparison**: only a few of the 23 screens were compared to `docs/ui/mocks/mai-gida.html` by eye (Explore, deed, keypad, landing). The 22-route sweep checks for page errors, blank screens and sideways scroll only. It cannot see Flutter overflow warnings in a release build, so "zero overflow" means no sideways scroll.
- **The APK** builds and is well-formed (label MaiGida) but has never been installed on a device or emulator.
- **Android and iOS** use the web API default `http://127.0.0.1:8000`; a real build needs `--dart-define=MAIGIDA_API_BASE=https://...`.
- **Security audit** (`docs/notes/mai-gida-security.md`, local only, the `docs/notes` folder is gitignored): not a penetration test. Open items: trusted-proxy setting is only right if the origin is reachable through CloudFront alone; no script content policy (the Livewire console needs inline scripts); HSTS and TLS depend on CloudFront; Sanctum token lifetime not reviewed.
- **MGP3** at property-test level covers the meter proof only (bill and video are covered at guard level). The MCP "canary code" test checks no code or hash material appears; it does not plant a real code.
- **Other apps**: the full e2e suites for WaybillSafe and InputRun were not re-run after two shared e2e files changed (each change affects mai-gida only).

## 4. Known faults and loose ends

- **DP2 flake**: package property test `DP2 a changed window moves nothing...` failed once in a full run, then passed in 22 isolated runs and two more full runs. The message was not captured. Treat as unexplained; if it recurs, run with `WK_SEED` and keep the output.
- **Uncommitted**: the Flutter screenshot PNGs under `docs/ui/flutter-web/` are rewritten by every sweep run and show as modified.
- **`docs/notes/` is gitignored**, so `spec-issues.md` and the security note exist on disk only.
- **Hermes board `mai-gida`**: all cards done. The watcher workflow `.kiro/workflows/mai-gida-watch.workflow.json` is idle; relaunch it before any new Hermes batch.

## 5. How to resume

- Tests: `cd mai-gida && composer test`; `cd mai-gida/mobile && flutter analyze && flutter test`; `php .kiro/hooks/tests/run.php`; `php .kiro/hooks/scripts/post-task-verify.php` before any tick.
- Web build: `bin/build-flutter-web` (builds into `mai-gida/public/app/`, ignored by git). Run it BEFORE `bin/deploy --app mai-gida`: deploy never builds Flutter and stops (`bin/deploy --app mai-gida --check-flutter` runs just the check) if `public/app/index.html` or `main.dart.js` is missing or older than `mai-gida/mobile`, because the assets sync uses `--delete`.
- Browser: `cd e2e && WK_E2E_PREFIX=wk_mg_e2e WK_E2E_PORT=8201 WK_E2E_AGENT_PORT=8290 npx playwright test --project=mai-gida`.
- APK: `cd mai-gida/mobile && GRADLE_USER_HOME=/tmp/mg-gradle-home flutter build apk --debug` (needs about 15 GB free).
- Keep 10 GB or more free: the disk filled three times during this build and killed three Hermes runs.
