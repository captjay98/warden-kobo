# MaiGida build state (Kiro owns this file)

Board: `hermes kanban --board mai-gida list`. Watcher: `.kiro/workflows/mai-gida-watch.workflow.json` (runs `_watch.py` on Haiku, wakes Kiro on a card change).

## Done on `build` (27 Nov)
- Ticked: M0.1-M0.5, M1.1-M1.5, M2.1-M2.4, M3.1-M3.6, M4.1, M4.2 (22 of 23; only M4.3 is left).
- Android: `flutter build apk --debug` built `app-debug.apk` (package `ng.maigida.maigida_mobile`, label MaiGida, target SDK 36, the Tubali fonts bundled). The shared `~/.gradle` cache is still broken; the build used an isolated cache (`GRADLE_USER_HOME=/tmp/mg-gradle-home`).
- Green: package 1,050 Pest; `mai-gida` 80 Pest; Flutter analyze clean and 42 widget tests; Playwright matrix 5/5 at 1440, 1024, 390, 360 (`e2e/specs/matrix-mai-gida.spec.ts`, run with `WK_E2E_PREFIX=wk_mg_e2e WK_E2E_PORT=8201 WK_E2E_AGENT_PORT=8290 npx playwright test --project=mai-gida`); hooks all pass.
- Flutter Web: `bin/build-flutter-web` builds into `mai-gida/public/app/` (gitignored build output, engine and fonts self-hosted).
- Security note: `docs/notes/mai-gida-security.md` (gitignored folder, kept locally).

## Open
- One unexplained flake: package property test DP2 failed once in a full run, then passed in 22 isolated runs and a second full run. Its message was not captured.
- Not done by design: M4.3 (cost check, live deploy, live Playwright). Needs the owner's go-ahead. No push has been made.
- Owner: drop the leftover databases `wk_lane_*` and `wk_lane_review*` when convenient (the shell guard blocks `dropdb`).

## Model and lane notes
- Hermes ran 13 cards: M1.1-M1.5, M2.1, M2.3, M3.1-M3.6. Kiro did M0.2, M0.3, M2.2, M2.4, M4.1, M4.2 and every review.
- Review caught defects in Hermes work that its own tests passed: fake users row, `now()`, an app copy of the code verifier writing package tables, empty double-letting fingerprint, no double-letting check at funding, a deed link that opened nothing, colours outside the theme, CDN-loaded Flutter engine and fonts.
