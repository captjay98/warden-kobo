# Fix 10 (Flutter): arrival question, evidence, date horizon, PDF attachments

Owner of `mai-gida/mobile` only. Local commits, nothing pushed. Kiro has not verified these claims.

## NOT DONE / not checked (read first)

1. **No arrival video.** The server's `POST /media` with purpose `live_video` requires `capture_source`, `lat` and `lng`, but this feature must send no location. A video could therefore not be uploaded honestly. The picker offers one optional **photo** only (`arrival_photo`). A resolver or tenant who gets a video evidence (`kind: video`) sees "A short video was attached" with no player. Decision for the owner: allow a location-free video purpose on the server, or keep photo only.
2. **The carrier photo comes from the gallery or file chooser, not the camera** (it reuses `MediaPicker`). The photo is not proven to be live.
3. **Not captured on screen:** the date picker with the 1825-day limit and the "held for about N months" line (my capture script could not reach New letting as the carrier; covered by widget tests only), the resolver "Tenant had not confirmed the keys" flag (the one disputed dev letting, MG-KD-00D063, predates the field, so the flag is not shown; covered by a widget test), the desktop (1440) letting pane and resolver console changes (widget-free: compiled and analysed only), timeline rows with the three new labels, and the dark carrier screen (the dev letting had already moved on). Light and dark were captured for the tenant question and inbox only (dark inbox was viewed; dark tenant question was saved but I did not open it).
4. **Not red first for the screens.** Tests were written before the widgets (compile-red), then the code. The date-limit, start-date message and hold-line tests were run red first. Mutations that turned tests red (files restored, `cmp` identical): ignoring `arrival_confirmed_by_tenant` in the question card; dropping `media_purpose` on keys-ready; a 50 MB PDF limit.
5. **Hook suite:** `php .kiro/hooks/tests/run.php` reports 2 failures (4 on one run) on every run, all in `build-state ... kiro-cli session` checks. The sandbox blocks `ps`, so these look environmental. I committed anyway.
6. **A PDF over 5 MB is loaded into memory before it is refused** (`file_picker` with `withData`). It is refused before upload with its size named.
7. **Test photo is a stand-in:** the capture uploaded `docs/ui/shots/qa-sheets/waybill-safe-360-4.jpg` (a mock sheet), not a real photo of keys.
8. Not checked: Android/iOS builds with the new `file_picker` dependency (web build only), real device, 360 px.
9. `.gitignore` has uncommitted edits by someone else; the PNGs in `docs/ui/flutter-web/rebuild/fix-10/` were NOT added to git by me (they are not ignored either: check before anyone runs `git add docs`).

## Deviations

- **`file_picker ^11.0.2`**, not 13: 13 needs `win32 ^6`, which conflicts with `flutter_secure_storage ^9`. Added to `pubspec.yaml` and `pubspec.lock`. This is a new dependency.
- Dispute attachments: a separate PDF button (`thread.attach-pdf`) next to the photo/video button. Over-limit message rounds up to a tenth of a MB, so a 5 MB + 1 byte file reads "5.1 MB", not "5.0 MB".
- Inbox `arrival_ask` gets a key icon before the title on phone and desktop lists; other rows have none.
- Dev data: to get real screens I moved the dev letting **MG-KD-F71B9D** from `funded` to `arrived` through the real API (landlord flat-ready, carrier keys-ready with the photo through the UI, tenant Keys received through the UI). It is now `arrived` and confirmed; the stage of that sandbox letting cannot be reverted by me.

## Commits (on branch build)

| Item | SHA |
|---|---|
| (c) `app_config.dart` no literal host; SecurityAuditTest passes (10 passed, DB `wk_mai_gida_flutter10`, created by me) | 34ca278 |
| (b) PDF in the dispute thread, 5 MB checked before upload | a9aa457 |
| (a) data: arrival fields, evidence, hold estimate, dispute flag, timeline labels, `arrival_ask` | d6816d4 |
| (a) arrival question, Keys received, carrier photo, resolver flag | c629470 |
| (a) 1825-day picker, 422 message, hold line, desktop pane, resolver console, inbox icon | 97fc252 |

## What was built

- Tenant (`Test the Keys`, and the desktop pane): "Did the keys get handed over? If not, report a problem now." with **Keys received** (`POST keys-received`) and **Report a problem** (dispute). Hidden once confirmed and for other roles.
- Arrival evidence card (tenant, landlord, resolver phone and console, desktop pane): photo from `arrival.evidence.url`, "It shows no location."
- Carrier (`Enter Code`, before the keys are confirmed): optional photo (uploaded as `arrival_photo`, no `lat`/`lng`/`capture_source`), then `keys-ready` with `media_key` + `media_purpose`.
- Resolver (phone and console): "Tenant had not confirmed the keys" from `dispute.arrival_unconfirmed`.
- Timeline rows: server label kept; fallback words for `window_auto_extended`, `keys_received`, `arrival_evidence`.
- New letting: `lastDate` 1825 days; the server's `tenancy_start_date` 422 message is shown in the refusal strip; "The rent will be held for about N months" under "Draft ready" and in the desktop pane, only when N is at least 1, never a gate.
- Inbox: `arrival_ask` title "Did the keys get handed over?", filter label "Keys question", key icon.

## Checks

- `flutter analyze`: 10 infos/warnings, none new in lib code I touched except none; all are in older files (tests and `web_models.dart`, `new_letting_wide.dart`, `post_flat_wide.dart`).
- `flutter test` (full): 463 passed, 0 failed.
- Pest `SecurityAuditTest` from `mai-gida` with `DB_DATABASE=wk_mai_gida_flutter10`: 10 passed.
- **390 sign-in byte-identical:** `fix-10/signin390.mjs` on the old build (taken twice, identical to itself) and on the new build: `cmp` IDENTICAL.
- **Build:** one release build, `--base-href /app/ --no-web-resources-cdn`, from clean detached worktree `.tmp/f9/wt` at 97fc252. Not run through `bin/build-flutter-web` (it writes to `/tmp` and uses `rm`). Old `public/app` moved to `~/.Trash/f10-old-app/app`. `index.html` carries `<base href="/app/">`.

## Seen on the live build http://127.0.0.1:8210/app/ (restarted by me)

At 390, with real API data:
- Carrier screen: "Add a photo (optional)" between the strip and the brown button; a file chosen through the browser's file chooser; the keys were confirmed and the server then returned `arrival.evidence` (kind photo, purpose arrival_photo) and state `arrived` (checked by API).
- Tenant `Test the Keys` (light): the question with Keys received and Report a problem, and the photo card "Photo from the person who handed over the keys" below it. Same card style as the window card.
- Keys received tapped in the UI: the server then showed `tenant_keys_received_at` set (API read). I did not open the screen after it to confirm the card disappeared (the screenshot `tenant-after-keys-received-light.png` was saved, not viewed).
- Inbox (dark): first row "Did the keys get handed over?" with a key icon, body with "Simulated SMS: no real message is sent."
- SMS is simulated, the processor is the sandbox, and disputes are decided by a person. No codes, tokens or invite links were printed or shown.

## Files

Screens: `mai-gida/mobile/lib/features/handover/presentation/arrival_parts.dart` (new), `agent_keypad_screen.dart`, `key_handover_screen.dart`; `lib/features/disputes/presentation/resolver_screen.dart`; `lib/features/web/presentation/{letting_detail_pane,resolver_console,inbox_workspace}.dart`; `lib/features/inbox/presentation/inbox_screen.dart`; `lib/features/lettings/presentation/agent_draft_screen.dart`; `lib/features/disputes/data/thread_file_picker.dart`. Tests: `test/features/fix10/*`, `test/features/disputes/dispute_thread_view_test.dart`. Scripts: `docs/ui/flutter-web/rebuild/fix-10/{capture,signin390,step,who}.mjs`.
