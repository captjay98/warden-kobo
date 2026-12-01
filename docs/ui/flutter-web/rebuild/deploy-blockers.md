# MaiGida deploy blockers (a to e)

Nothing was deployed, pushed or spent. All checks ran locally on Postgres database `wk_mai_gida_deploy`.

## NOT DONE / not checked

- The CloudFront Function and the new `/app/*` behaviour were never run on AWS. Only the YAML shape, the `ServerlessLint` check (clean) and the rewrite JS (run under local node) were tested. `bin/deploy --app mai-gida --render` (full CloudFormation render) was not run.
- `/app` without a trailing slash does not match the `/app/*` behaviour, so the function never sees it and CloudFront sends it to the Lambda origin. The function still rewrites it if a behaviour is later added for `/app`.
- S3 disk behaviour was tested with `Storage::fake('s3')` only. No real bucket, IAM permission or `lastModified` call on S3 was exercised.
- `bin/build-flutter-web` was not run. `bin/deploy --app mai-gida --check-flutter` currently fails on this tree, correctly, because `mobile/lib` is newer than `public/app` (the build is from 2026-11-29). Rebuild before any deploy.
- M4.3 and every other tick are untouched.
- Hook suite: 2 failures, both `build-state` kiro-cli session checks (the sandbox blocks `ps`). Environmental; hooks not edited.

## Deviations

- `mai-gida/app/Services/Lettings/LettingDetail.php` is changed in 2534be9. It read `DisputeEvidence::DISK`, which no longer exists; the one-line change calls `DisputeEvidence::disk()`. Leaving it would break dispute evidence on every letting detail.
- Receipt and dispute disks use two env vars, `MAIGIDA_RECEIPTS_DISK` and `MAIGIDA_DISPUTES_DISK` (config `mai-gida.receipts.disk`, `mai-gida.disputes.disk`), not one shared var.
- `.kiro/specs/mai-gida/tasks.md` (spec-builder owned): only the M4.3 verification parenthetical changed, to "MaiGida checks: `/app/` loads, API calls go to the same origin, no console errors, a photo uploads and shows". No tick.

## Per blocker

| | Commit | What |
|---|---|---|
| a | bfd4ccf | `serverless.yml` sets `MAIGIDA_MEDIA_DISK: s3` |
| b | 2534be9 | `ReceiptService::disk()` and `DisputeEvidence::disk()` replace the `local` constants; every read and write uses them; default stays `local`. Tests: `ConfigurableDisksTest` (4) and a receipt test in `HandoverAndDisputeTest`, both using `Storage::fake('s3')` |
| b | bfd4ccf | `serverless.yml` sets both new vars to `s3` |
| c | bfd4ccf | `AppIndexRewriteFunction` (cloudfront-js-2.0, viewer-request) on `/app/*`, rewrites `/app` and `/app/` to `/app/index.html`; `ServerlessConfigTest` runs the JS for five URIs including `/app`, `/app/`, `/app/main.dart.js` |
| d | da120b8 | M4.3 wording, one line |
| e | 77340ed | `bin/deploy` calls `assertFlutterBuilt()` before any AWS call or secret (skipped with `--skip-assets` or `--secrets-only`): `public/app/index.html` and `main.dart.js` must exist and be newer than `mobile/lib`, `web`, `assets`, `pubspec.yaml`, `pubspec.lock`. It never builds. New `--check-flutter` option runs only the guard. Header comment and `docs/mai-gida/REMAINING.md` say to run `bin/build-flutter-web` first. Tests: `DeployFlutterGuardTest` (5) |

## Mutation checks (each seen failing, then restored)

Disputes disk forced to `local`; receipts disk forced to `local`; one rewrite condition removed from the function; mtime comparison in the guard disabled.

## Test results

- Targeted run (ConfigurableDisksTest, ServerlessConfigTest, DeployFlutterGuardTest, HandoverAndDisputeTest, SecurityAuditTest): 39 passed, 432 assertions.
- Full mai-gida Pest suite: 310 passed, 4593 assertions, 0 failed. `SecurityAuditTest` "Flutter app talks to one configured API base only" passes at this HEAD.
