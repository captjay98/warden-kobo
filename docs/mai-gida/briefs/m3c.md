# Lane m3c (DeepSeek): Flutter screens 12-23 and builds

Read `docs/mai-gida/briefs/_common.md` first, then:
- requirements.md: MG-R6, MG-R7, MG-R11, MG-R12; design.md: §8, §10, §11; tasks.md: M3.4, M3.5, M3.6
- UI: `docs/ui/mocks/mai-gida.html`, `docs/ui/screens.md`

Worktree `.worktrees/m3c`, branch `mg/m3c`. Work in `mai-gida/mobile/`.

## Tasks (one commit each)
- M3.4 Screens 12-15 (Landlord Ownership and Dagi Lock, Tenant Deed Review with En/Ha/Pcm highlights and split bar, NIP Virtual Account Checkout, Landlord Marks Keys Ready) with widget tests.
- M3.5 Screens 16-23 (Key Handover and Codes, Agent Keypad, Open Dispute, Human Dispute Resolver, Receipt and Year-2 Renewal, My Holds, Inbox, Settings) with widget tests.
- M3.6 `flutter build web --base-href /app/` into `mai-gida/public/app/`, `flutter build apk --debug`, `flutter test && flutter analyze`.

## Notes
- Same Flutter rules as m3b. Inbox cards have no coloured left stripes. Codes are fetched when the screen opens and kept only in that screen's state, never logged.

## Verify before `complete`
- `cd mai-gida/mobile && flutter analyze && flutter test` clean; web and debug APK builds succeed.

## Shared files (lane m3b edits the same app)
- Lane m3b writes screens 01-11 in parallel. Only touch the route entries for screens 12-23 in the GoRouter shell and keep every route change as small as possible; Kiro resolves the merge. Do not reformat or reorder the router, the theme or `ApiClient`.
- M3.6 needs all 23 screens. Do not start M3.6 until its card is unblocked; Kiro merges `mg/m3b` into your lane first. Then build and commit `mai-gida/public/app/` only if `build` already tracks that directory (if not, report the build size and path and do not commit the output).
- The API already exists on `build` (`mai-gida/tests/Feature/ApiV1ContractTest.php` shows real requests and responses). Do not invent endpoints; if one is missing, `block` the card. Note: only the carrier (agent) can enter a code; the tenant reads codes out. The agent keypad screen is the one that submits both the release and the reject code.
