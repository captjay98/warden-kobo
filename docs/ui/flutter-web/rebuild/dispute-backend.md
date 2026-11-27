# Dispute backend: resolver acts in-app (16), reasons and evidence (15), neutral summary

Authority: phones 15 and 16 in `docs/ui/mocks/mai-gida.html`, 390 px; M3.5 and MG-R7.4, MG-R9.3d. Built with `--base-href /app-f/` into `mai-gida/public/app-f` (in `mai-gida/.gitignore`), viewed at http://127.0.0.1:8210/app-f/.
PNGs (untracked) beside this file: `dispute-backend-{mock,app,pair}-{15,16}.png` (pair = mock left, app right) and `dispute-backend-app-16-sheet.png` (the summary sheet open).

Proof
- Pest: `HandoverAndDisputeTest` 9 passed (4 new, written red first: 2 failed before the code, the other 2 are guards that held). `ApiV1ContractTest` + `McpMaiGidaTest` + `tests/Arch`: 1 failure, `zero secrets/codes leaked`, see "Found, not fixed".
- Mutation: `LettingPolicy::isResolver` forced to `false` makes "a member granted resolver ... resolves" fail (1 failed, 8 passed); restored.
- `flutter analyze` no issues. `flutter test` 64 passed, 0 failed (full suite). The two dispute groups in `m3_5_handover_dispute_hub_screens_test.dart` were red before the screens changed (reasons sent, summary row, remaining amount).
- Live, through the app UI at `/app-f/`: tenant 08030000001 ticked two reasons, added the photo and pressed Freeze on `MG-KD-8E9AC4`; resolver 08030000005 (made with `warden:member`, `warden:grant ... resolver`) read it, typed ₦900,000 refund and ₦300,000 landlord and pressed Settle; the deal is `resolved`. No SQL, no ledger/party/escrow table written.

## 1. Resolver can act (no package change needed)
`PartyGate::roles()` already derives `resolver` from `wk_grants` (workspace-wide, needs a deal) and `PartyGate::apply` already lets that role fire `resolve`. Only the app's own lookup refused the resolver.
- `LettingPolicy::isResolver(user, letting)`: same workspace, deal exists, deal state is `disputed_pending_resolution`, and `PartyGate::roles()` contains `resolver`. No grant check of ours.
- `LettingLookup::forPartyOrResolver` (used by `GET /lettings/{ref}` and `POST /lettings/{ref}/resolve`). `forUser` also lists disputed lettings for a member holding the resolver grant (otherwise the resolver has no way to find one).
- Parties: still `isParty`; on resolve `PartyGate` refuses (403, ledger unchanged, tested for tenant, landlord, agent). An ungranted member gets 404. A granted resolver gets 404 on a letting that is not disputed.
- Other endpoints (`disputes`, `codes/*`, `landlord-lock`, ...) still use `forParty`, so a resolver cannot open a dispute or touch codes.

## 2. Screen 16 neutral summary
The server writes it (`TimelineDisputeSummarizer`, three bullets, no fault, no amounts). `GET /lettings/{ref}` now carries `dispute: {reasons, evidence, summary, remaining_minor, remaining_display}` and `summary` plus the remaining amount appear for the resolver only. The client no longer composes bullets: `dispute_summary.dart` was deleted.
Layout: no new card. One row, "Dispute summary / 2 reasons ›", at the top of the mock's existing card; it opens a bottom sheet with the reasons, the evidence count and the three bullets. The mock has no such row, this is the one addition.

**Bug found and fixed on the way:** the screen allocated against the letting's `total_hold_minor`, but the hold's remaining excludes the agency fee (₦1,320,000 total, ₦1,200,000 remaining), so every real submit was refused "off by 12000000". The screen now uses `remaining_minor` for "Frozen", "left to allocate" and the button. The mock's ₦1,320,000 therefore reads ₦1,200,000 here.

## 3. Screen 15 reason and evidence
- `POST /lettings/{ref}/disputes` accepts `reasons`: array (max 3, distinct) of `another_tenant_inside`, `keys_do_not_open`, `flat_does_not_match_photos`; anything else is 422 and the deal stays `arrived`. The screen ticks are multi-select (as in the mock), so it is an array, not one value. Stored in `storage/app/private/disputes/<ref>.reasons.json` beside the evidence manifest (the design gives disputes no table); read back in `dispute.reasons`.
- Evidence photo: not a real upload. requirements.md 7.4 says "optional photo/video evidence" and the existing `DisputeRequest` says the upload belongs to media storage with the dispute holding only the key. Left as the placeholder key (`disputes/<ref>/evidence_1.jpg`); marked `shortcut:` in `open_dispute_screen.dart`.

## Found, not fixed
- `ApiV1ContractTest > zero secrets/codes leaked` fails on `storage/logs/laravel.log` (shared with the dev server, not the test DB): six old stack traces from `AuthController` contain the first 16 characters of a password (`'correct-horse-s...'`) as PHP trace arguments. Not caused by this change; it needs `zend.exception_ignore_args=On` (or `exception_ignore_args`) in production and a log clean. Test passes if the log is cleared; I did not touch the log.
- Resolver rows: "Payout to Agent" stays although the agency fee is outside the remaining hold; I did not change what the agent row means.
- Not checked: 360 px, the Playwright matrix, APK (not built).

Local data: members `08030000005` Hauwa Arbiter (resolver, password `maigida-local-1`); `MG-KD-8E9AC4` is now `resolved` with reasons `another_tenant_inside, keys_do_not_open`. `MG-KD-00D063` is still disputed (opened before reasons existed).
