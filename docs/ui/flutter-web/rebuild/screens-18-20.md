# Screens 18-20 (My lettings, Inbox, Settings) and the shell

Authority: phones 18, 19, 20 in `docs/ui/mocks/mai-gida.html`, 390 px. Built with `--base-href /app-c/` into `mai-gida/public/app-c` (now in `mai-gida/.gitignore`), viewed at http://127.0.0.1:8210/app-c/.
PNGs (untracked) beside this file: `screens-18-20-{mock,app,pair}-{18,19,20}.png`. Pair = mock left, app right. App shots are signed in as tenant 08030000001, all data made through `/api/v1` (listings, lettings, lock, checkout, signed sandbox webhook, flat-ready, keys-ready, reveal + reject codes). No ledger or party table written.

Proof: `flutter analyze` no issues. `flutter test` 60 passed, 0 failed (one run showed a failure in `auth/repository_error_test.dart` while another worker was editing auth files; the next run was green). Pest `ApiV1ContractTest` 4 passed (before the final Flutter-only edits).

## Done
- Shell: plaster ground with the mock's dotted texture (14 px grid, 1 px dots, rgba(141,51,20,.085)) painted once in `app.dart`; scaffolds are transparent so every screen shows it. Bottom tabs are text only (`tubali_shell.dart`).
- 18: dark gradient total card (label, mono amount without kobo, green "Meters & landlord accounts locked"), `.row-item` rows with house tile and mock chips (Keys ready / Lock bank / Rejected), full-width primary "+ New letting or check quote" pinned to the bottom (new `footer` on `TubaliMain` / `TubaliFormScaffold`), house icon in the head. Row titles are "Neighbourhood, City" (the list API has no property name, so the repository looks up each public listing).
- 19: one paper card, hairline-split rows, unread dot, bold title, mono time, muted body, "Mark all alerts read" pinned to the bottom.
- 20: Payout bank (Locked), Verified meter (Bound), Year-2 renewal alert and Handover haptics as 46x26 mock switches, stop-coloured sign-out pinned to the bottom. Profile edit and agent links are no longer inline.

## Where the mock has no backing data, or the app differs
1. Profile edit and agent invite are kept as two extra rows ("Your details", "Your letting agent") that open sheets. They are not in the mock. Agent links are required by warden-kobo R23.9 (standing agent relationship). Profile edit (`PATCH /api/v1/settings`) is in the API (MG-R10.1) but no requirement says it must be on this screen; say if you want the row removed.
2. Backend change outside the screens: `GET /api/v1/me` now also returns `payout_label` and `meter_label` (own masked payout via `PayoutAccountStore::maskedLabel`, own latest verified prepaid meter). Without it the payout and meter rows had no data. File: `mai-gida/app/Http/Resources/UserResource.php`. No Pest test added for the two fields.
3. "Locked" on Payout bank means a payout account is saved; the API has no separate lock flag. Meter number is shown normalised ("KAEDCO 45011111222", hyphens stripped by the server); the mock shows hyphens.
4. Inbox titles: the API sends only `kind` and body, so the title is a fixed name per kind (arrival = "Keys ready", else "Notice" etc.). The mock's specific titles ("Keys ready at Barnawa GRA") and the two other mock notice types (landlord locked, refunded) are not produced by the backend; only arrival/deadline/blocked/dispute/otp notices exist. Body shows the real SMS text. Times are real (today HH:MM), not "Yesterday".
5. Inbox tab dot: shows while unread > 0 and the Inbox tab is not current. Opening the inbox marks all read (server behaviour), so the dot is only seen before the first open.
6. Rejected row sub-line shows the held amount and role ("₦990,000 · Tenant"); the mock shows "₦0 agent · Refunded" (no API field for agent payout).
7. The haptics and renewal switches are local state only; no setting is stored server-side.
8. Header icons: mock settings icon is a crosshair circle, the app uses the Material settings gear. Other header icons match.
9. Active tab fill: the mock is plain tubali-soft; in the app screenshot the pointer hover adds a slight darker tint. Not verified without hover.
10. The list is longer than the mock (5 rows, "5 Active", ₦8,690,000) because earlier failed seed attempts left two un-funded drafts in the local DB (Ungwan Rimi, Surulere). The mock state (2 active + 1 rejected) is not reproduced exactly; per-row looks match.
11. Mock phone frame (rounded black bezel, 38 px radius) is not in the app.
12. Sheets (details, agent) were not screenshotted.

## Local data added (dev DB `wk_dev_mai_gida`, not git)
Members 08030000001-3 got bank + meter proofs; a fourth member 08030000004 (Landlord Ngozi, same password) exists; `.env` got `PAYSTACK_WEBHOOK_SECRET=local-sandbox-webhook-secret` so the sandbox funding webhook can be signed locally (`.env` is ignored by git).
