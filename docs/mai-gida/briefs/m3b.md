# Lane m3b (DeepSeek): Flutter screens 01-11

Read `docs/mai-gida/briefs/_common.md` first, then:
- requirements.md: MG-R3, MG-R4, MG-R8, MG-R11; design.md: §8, §10; tasks.md: M3.2, M3.3
- UI: `docs/ui/mocks/mai-gida.html`, `docs/ui/screens.md`

Worktree `.worktrees/m3b`, branch `mg/m3b`. Work in `mai-gida/mobile/`.

## Tasks (one commit each)
- M3.2 Screens 01-05 (Sign Up, Sign In, SMS OTP, Payout Bank NUBAN/NIN, 3-path Property Proof) with widget tests.
- M3.3 Screens 06-11 (Explore, Flat Detail with One-Tap Lock/Invite, 20-sec Post Flat, Quote Checker and Link Importer, Agent Draft with inline rule strip, Shareable Invite) with widget tests.

## Notes
- Feature-first folders, Repository pattern through `dioProvider`, `TubaliTokens` only. Wire to `/api/v1/*` through the existing `ApiClient`.

## Verify before `complete`
- `cd mai-gida/mobile && flutter analyze && flutter test` clean.

## Shared files (lane m3c edits the same app)
- Lane m3c writes screens 12-23 in parallel. Only touch the route entries for screens 01-11 in the GoRouter shell and keep every route change as small as possible; Kiro resolves the merge. Do not reformat or reorder the router, the theme or `ApiClient`.
- Read `.kiro/specs/mai-gida/design.md` §8 for the API envelope. The API already exists on `build` (`mai-gida/tests/Feature/ApiV1ContractTest.php` shows real requests and responses). Do not invent endpoints; if one is missing, `block` the card.
- Lessons in `_common.md` apply (no `now()`-style shortcuts; here: no literal colours, no direct HTTP in screens).
