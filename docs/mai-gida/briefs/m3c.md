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
