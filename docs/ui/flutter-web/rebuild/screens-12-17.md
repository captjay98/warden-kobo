# Screens 12-17 (keys ready, test the keys, keypad, report problem, resolve dispute, receipt)

Authority: phones 12-17 in `docs/ui/mocks/mai-gida.html`, 390 px. Built with `--base-href /app-e/` into `mai-gida/public/app-e` (in `mai-gida/.gitignore`), viewed at http://127.0.0.1:8210/app-e/.
PNGs (untracked, never commit: 13 and 14 show real single-use codes) beside this file: `screens-12-17-{mock,app,pair}-{12..17}.png`. Pair = mock left, app right. The mock PNGs are the `.phone` element, so they include its rounded bezel; the app PNGs are the bare 390x812 page.

Proof: `flutter analyze` no issues. `flutter test` 62 passed, 0 failed (full suite, run after the last edit; an earlier run had 5 failures in the 06-08 worker's unfinished files, gone by the final run). New `test/features/handover_parts_test.dart` (2 tests: naira input formatter, month span). Three stale assertions updated in `m3_4`/`m3_5` tests (flat label, release-code prompt, resolver start state). Pest `ApiV1ContractTest` 4 passed (red first on `tenant_name`/`landlord_name`).

App shots signed in as the right member per screen, data made through `/api/v1` only (listing, letting, lock, checkout, signed sandbox webhook, flat-ready, keys-ready, dispute, reveal, submit): 12 landlord 08030000002 on a funded letting; 13 and 15 tenant 08030000001 and 14 agent 08030000003 on an arrived letting; 16 on a letting in `disputed_pending_resolution`, split typed on screen; 17 a `completed_released` letting.

## Done
- Shared pieces in `lib/features/handover/presentation/handover_parts.dart` (new, because `lib/core` belongs to other workers): `HKv`/`HKvRow` (.kv), `HRuleStrip` (.rule-strip, with and without hairline), `HDock` (.p-dock), `HCheckTile` (.check-tile, green when ticked), `HChip`, `HSoftButton` (.btn-soft), `HErrorCard`, `NairaInputFormatter`, `monthSpan`, `reminderMonth`. Screens also use core `TubaliCard`, `TubaliMain(gap: 12)`, `TubaliPillRow/Button`, `TubaliButtonStyles.danger`.
- 12: tenant row added, flat row, brass rule strip, dock button; head icon key.
- 13: three tiles (first two ticked), dock with the Release and Reject code tiles side by side and "Report a problem instead".
- 14: four wells, mock keypad (2 px hairline under each key), rule-strip card, dock holds the pad. Fee figures are real.
- 15: reasons are green tick tiles (first ticked), evidence is a row with file name and a Ready chip, red dock button via `TubaliButtonStyles.danger`, muted line under it, no pill in the head.
- 16: rows are the mock's `.kv` with mono amounts typed in place as "₦1,320,000"; ok-green dot and "₦0.00 left to allocate" once the split sums; the timeline card is gone.
- 17: Keys accepted / Rejected (₦0) pills, money hero with landlord name, Stamped/Refunded chip, agent fee, Year-2 strip with the real reminder month.
- Backend (read-only, outside the feature folders): `GET /api/v1/lettings` and `/lettings/{ref}` now return `tenant_name` and `landlord_name` (`mai-gida/app/Http/Resources/LettingResource.php`, served only to the letting's parties). `LettingView` got `tenantName` and `flatTitle`; the 09-11 worker added `landlordName` to the same file at the same time and I merged the two.

## Remaining differences
1. **14 has a Release code / Reject code toggle the mock lacks.** Kept on purpose: the mock recognises its two demo codes by their digits, but the server checks a code per kind and counts wrong tries, and the app never holds the tenant's code. The agent says which code was read out. Rendered as the mock's `.pill-btn` row.
2. 14 prompt text: the mock says "Tap 4829 or 7314", which would print the codes. The app says "Ask the tenant for a code". Fee line is the real one ("Release pays ₦120,000 · Reject pays ₦0").
3. 14 also has a "keys are at the flat" card and button when the letting is still `dispatched` (needed to reach `arrived`; not in the mock).
4. 13 shows "No code is needed now" (a rule-strip card) while the letting is not `arrived`; the mock has only the arrived state. Codes in the app are the server's, not 4829/7314.
5. **15: the chosen reason is not sent.** `POST /disputes` has no reason field. "Add evidence photo" (shown before a photo exists, with an "Add photo" chip) records a placeholder media key `disputes/<ref>/evidence_1.jpg`; there is no upload, so the file name differs from the mock's `door_lock_barnawa.jpg`. Both are marked as shortcuts in the file.
6. **16: the resolver cannot act through `/api/v1` today.** `LettingPolicy::isParty` admits only tenant, landlord and agent, so a staff resolver (granted with `warden:grant <phone> resolver`) gets 404 on `GET /lettings/{ref}`, and a party who opens the screen is refused by `PartyGate` on submit. I did not change authorization. The screen was checked as a party (read and typing only, nothing submitted). Needs an owner decision.
7. 16: amounts start at ₦0 and the person types the split; the mock's pre-filled ₦1,320,000 refund was typed in for the screenshot. No platform-fee row (the mock has none); platform share is sent as 0. The button reads "Settle & refund ₦X" only when the whole hold goes to the tenant, otherwise "Settle this split", and is disabled until the split balances. The neutral timeline (`DisputeSummary`, MG-R9.3d) is not drawn; the class and its data remain unused by any screen. The head uses the Material scales icon, the mock's is a custom balance glyph.
8. 17: the Keys accepted / Rejected pills show the letting's real outcome and do not respond to taps (the mock toggles between two previews). On a rejected letting the Year-2 strip is hidden (the mock keeps it). The rejected state was not screenshotted. The tenant sees the landlord's account name, not "Alhaji Musa Bello" (seed data: "Landlord Ngozi"); tenancy dates read "Jan 2033–Dec 2033" because the local DB's double-letting guard forced a distant date range for the seed letting.
9. 12/13: seed data differs in text only: tenant "Tenant Amina" not "Hajiya Amina Sani", flat "2-bed flat, Barnawa GRA" not "2-Bed, Barnawa GRA".
10. Head icons are Material stand-ins for the mock's custom glyphs (key, balance); 14 and 17 icons match.
11. Mock phone bezel (rounded black frame) is not in the app. The Keys-ready "already marked ready" and every error/busy state were not screenshotted. Receipt download only shows a snackbar; the bytes are discarded (existing behaviour).
12. Pressed key tint in 14's PNG (key 8) is the pointer hover left over from the click on the page; not a state.

## Local data
Dev DB `wk_dev_mai_gida` now also holds lettings MG-KD-8E9AC4 (funded), MG-KD-00D063 (disputed), MG-KD-C1D416 (released), plus several unfunded locked drafts left by my first seed attempts that failed the double-letting guard. No ledger, party or escrow table was written directly.
