# B items fix (B2, B3, B4, B6, B7)

Commits on `build`, in order: `6697f15` and `5cfb1d2` (server, B7 and B6), `df3ae66` (Flutter, B6 and B7 text reaches the screen), `06b0b31` (B3, dispute thread header), `88d4d4d` (B4, carrier screen), `5ba7a1e` (B2, start date format hint).

## Checked on 1 Dec, after the fixes

- Flutter: `flutter test` 473 passed.
- Pest (mai-gida, own `wk_*` Postgres database, `composer test`): 316 passed, 4787 assertions.
- `/app/` rebuilt once from `5ba7a1e` sources (`flutter build web --base-href /app/`). No `lib` file is newer than `main.dart.js`.
- `http://127.0.0.1:8210/app/` returns 200 after a restart.

## Not checked

- The five fixes were not looked at on screen after the rebuild. Only widget and feature tests cover them.
- The byte-identical 390 sign-in check was not re-run after these commits.
- `flutter analyze` was not re-run (10 older issues were reported earlier).
- B8 (desktop left rail) is not built, by choice (`post-hackathon-cleanups.md`).
