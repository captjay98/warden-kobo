# MaiGida build state (Kiro owns this file)

Board: `hermes kanban --board mai-gida list`. Watcher: `.kiro/workflows/mai-gida-watch.workflow.json` (runs `_watch.py` on Haiku, wakes Kiro on a card change).

## Done on `build` (27 Nov)
- Ticked: M0.1-M0.5, M1.1-M1.5, M2.1-M2.4, M3.1-M3.5, M4.1, M4.2.
- Green: package 1,050 Pest; `mai-gida` 80 Pest; Flutter analyze clean and 42 widget tests; Playwright matrix 5/5 at 1440, 1024, 390, 360 (`e2e/specs/matrix-mai-gida.spec.ts`, run with `WK_E2E_PREFIX=wk_mg_e2e WK_E2E_PORT=8201 WK_E2E_AGENT_PORT=8290 npx playwright test --project=mai-gida`); hooks all pass.
- Flutter Web: `bin/build-flutter-web` builds into `mai-gida/public/app/` (gitignored build output, engine and fonts self-hosted).
- Security note: `docs/notes/mai-gida-security.md` (gitignored folder, kept locally).

## Open
- M3.6, Android part only: `flutter build apk --debug` is not verified. The shared `~/.gradle` cache lost the Kotlin build-tools impl jars in the disk-full crash, and a clean cache needs about 6 GB plus headroom. Fix: owner frees about 15 GB, or repairs the shared cache (`~/.gradle/caches/9.5.0/transforms` and the `org.jetbrains.kotlin/kotlin-build-tools-impl` entries), then run `flutter build apk --debug` in `mai-gida/mobile`. Hermes card `t_4dae443c` is in triage with this note.
- One unexplained flake: package property test DP2 failed once in a full run, then passed in 22 isolated runs and a second full run. Its message was not captured.
- Not done by design: M4.3 (cost check, live deploy, live Playwright). Needs the owner's go-ahead. No push has been made.
- Owner: drop the leftover databases `wk_lane_*` and `wk_lane_review*` when convenient (the shell guard blocks `dropdb`).

## Model and lane notes
- Hermes ran 13 cards: M1.1-M1.5, M2.1, M2.3, M3.1-M3.6. Kiro did M0.2, M0.3, M2.2, M2.4, M4.1, M4.2 and every review.
- Review caught defects in Hermes work that its own tests passed: fake users row, `now()`, an app copy of the code verifier writing package tables, empty double-letting fingerprint, no double-letting check at funding, a deed link that opened nothing, colours outside the theme, CDN-loaded Flutter engine and fonts.
