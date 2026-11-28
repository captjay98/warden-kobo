# MaiGida completeness audit (spec vs mock vs app)

Read-only audit, 27 Nov 2026, against HEAD with Flutter round 3 commits (`7d50183`) and server fix 3 (`b4d38ef`). Sources read: `.kiro/specs/mai-gida/{requirements,tasks}.md`, `mai-gida/mobile/lib/**` (router, every `showModalBottomSheet`/`showSnackBar` use), `mai-gida/routes/{api,web}.php`, `docs/ui/mocks/mai-gida.html` (20 phones). Not run: no app was started for this audit; "in app" means found in code. design.md was not read in full.

Key: **Y** found in code or mock, **N** not found (grep or read), **P** partly, **?** not checked.

## Headline

- The spec says 23 screens (MG-R11.2); the mock draws 20 (`s01`..`s20`). Spec screens 06 to 08 (Explore, Flat detail, Post flat) and 21 (My Holds) have no mock phone. The app has all four.
- Spec 4-tab nav is Explore, Holds, Check, Inbox (MG-R11.3). The mock's tabs are Lettings, Inbox, Bank, Settings. The app follows the mock (router comment in `app_router.dart`), so the spec text and the mock disagree and the owner has not ruled.
- tasks.md M3.2 to M3.5 are unticked (screenshot pair review pending), M4.3 (deploy) is open.

## Screens and flows

| Item | Spec ref | In mock? | In app? | Verdict |
|---|---|---|---|---|
| Sign up | MG-R10.1, R11.2 (01) | Y s01 | Y `sign_up_screen.dart` | Built. App adds Password field (API needs it). |
| Sign in | R10.1 (02) | Y s02 | Y | Built. Biometric strip says not available (no `local_auth`). |
| Phone code (OTP) | R10.1 (03) | Y s03 | Y `verify_otp_screen.dart` | Built. Phone is simulated, owner-known sandbox honesty. |
| Payout bank NUBAN + NIN | R4.1 (04) | Y s04 | Y `bank_kyc_screen.dart` | Built. |
| Property proof A meter | R4.2a (05) | Y s05 | Y `property_proof_screen.dart` | Built, live lookup. |
| Property proof B bill (upload, 90-day) | R4.2b | P: pill only, no upload state | P: takes a typed `media key` text field (`_billMediaKey`), no file picker | **Gap**: no real upload. Not in pubspec: no `image_picker`/`file_picker`. |
| Property proof C live video + GPS | R4.2c | P: pill only | P: sends `captureSource: 'camera'` without recording (no camera or geolocator plugin in pubspec) | **Gap**: sends a claim of camera capture the client does not make. Server needs `capture_source=live_camera` plus GPS; the app cannot honestly satisfy that. |
| Explore feed | R3.1 (06) | N | Y `explore_screen.dart` | **No mock.** Filters in UI: state pills (KD/FC/LA) and Verified only. `ExploreFilters` model also has `city`, `bedrooms`, `maxTotalYearOneMinor`, but the screen shows no control for them. R3.1 asks for city, bedrooms, budget. Gap. |
| Explore empty / loading | R3.1 | N | Y keys `explore.empty`, `explore.loading` | Built. |
| Flat detail, One-tap lock / Invite to Hold | R3.2, R3.6 (07) | N | Y `flat_detail_screen.dart` | **No mock.** Built. |
| Post flat (20-sec) | R3.2 (08) | N | Y `post_flat_screen.dart` | **No mock.** Spec lists "photos" in the quick step: no photo field in the app (grep for photo/image finds nothing). Gap. |
| Quote checker (paste quote or link) | R3.6, R8.3 (09) | Y s06 | Y `quote_checker_screen.dart` | Built. Lagos caution row differs from mock (server fix 3 `b4d38ef` landed after round 2: check on rebuild). |
| Agent draft + rule strip | R2.6 (10) | Y s07 | Y `agent_draft_screen.dart` | Built. |
| Shareable invite (guest) | R3.6 (11) | Y s08 | Y `shareable_invite_screen.dart`; web `/l/{token}` | Built both. |
| Landlord lock | R5.1 (12) | Y s09 | Y `landlord_lock_screen.dart` | Built. |
| Tenant deed review + En/Ha/Pcm | R9.3c (13) | Y s10 | Y `tenant_deed_review_screen.dart` + `deed_plain_words_sheet.dart`, `deedLocaleProvider` | Built. Highlights are produced by app code (`deed_highlights.dart`) in three languages, not read from the server's `DeedExplainerInterface`. Not checked whether the two agree. |
| NIP checkout + expiry | R6 (14) | Y s11 | Y `nip_checkout_screen.dart`, expired notice key `nip-expired-notice` | Built. Expiry window hardcoded (`shortcut:` in `checkout_repository.dart`); owner decision open. |
| Keys ready | R7.1 (15) | Y s12 | Y `keys_ready_screen.dart` | Built. |
| Tenant codes | R7.1 (16) | Y s13 | Y `key_handover_screen.dart` | Built (1:1 in round 2). |
| Agent keypad (release/reject) | R7.2, R7.3 | Y s14 | Y `agent_keypad_screen.dart` | Built. Round 2 note: reject-code entry by agent was listed as open in the handover. |
| Open dispute + evidence | R7.4 (18) | Y s15 | P `open_dispute_screen.dart` | **Gap**: "Add evidence photo" records a placeholder key and uploads nothing (`shortcut:` comment, line 23). Evidence capture is not real. |
| Resolver split | R7.4 (19) | Y s16 | Y `resolver_screen.dart` + a sheet (`showModalBottomSheet` at line 299) | Built. Mock's allocated state was not captured in round 2. Neutral 3-bullet summary (R9.3d): spec asks for it, not checked in UI. |
| Receipt PDF | R7.5 (20) | Y s17 | **P** `receipt_screen.dart` | **Bug/gap**: `receiptPdf()` returns the bytes and the screen discards them, then shows "PDF receipt downloaded". Nothing is saved or opened (verified in `handover_repository.dart` and `receipt_screen.dart`). |
| Year-2 renewal reminder | R7.5 | Y s17 (copy), s20 toggle | P | Server: `RenewalService::schedule` creates a `renewal_reminders` row on receipt. No code found in `mai-gida/app` that reads `remind_on_date` to send it (grep). App: Settings toggle `_renewal` is local `setState` only, never sent to `PATCH /settings`. **Gap**: reminder is stored, never delivered; toggle does nothing. |
| My lettings / My holds | R11.2 (21) | Y s18 | Y `my_holds_screen.dart` | Built. Empty state present (`No holds yet...`). |
| Inbox | R11.3 (22) | Y s19 | Y `inbox_screen.dart` | Built. "Mark all alerts read" only invalidates the list and shows a snackbar; messages are marked read by opening the inbox (comment in the file). |
| Settings (bank, meter, renewal, haptics, sign-out) | R11.2 (23) | Y s20 | Y `settings_screen.dart` | Built apart from the renewal toggle above. |
| Profile edit ("Your details") | none found | N | Y sheet | App-only. The spec has no requirement for it. |
| Agent invite and link | R23.9 (warden-kobo) | N | Y `agent_links_card.dart` sheet; API `/agents*` | App-only, no mock. |
| Sign out | R10.1 | Y s20 | Y `_signOut` clears the token | **P**: no navigation after sign-out is coded in `_signOut`; the router has no `redirect:` (grep). Whether the screen falls back to sign-in not checked at runtime. |
| Token expiry / 401 | R10.1 | N | **N** | `error_interceptor.dart` maps every failure to `ApiFailure`; no 401 branch, no `redirect`, no `refreshListenable` in `app_router.dart`. An expired token leaves the user on the same screen with an error. The router starts at `/holds` signed out. Gap. |
| Language toggle (whole app) | R9.3c only for deed | N | N | Only the deed highlights have En/Ha/Pcm. No app locale; spec requires nothing more. |
| Offline / network error | R10 | N | P | One generic message ("Could not reach MaiGida...") and per-screen retry on some screens (`landlord_lock_screen` has "Try again"). No offline queue or banner. Not a spec requirement. |
| Loading states | none | N | Y | Present on all fetch screens listed in code (`CircularProgressIndicator`). |
| Empty states | none | N | P | Holds, Inbox, Explore have them. Lettings/Check not checked. |
| Error states | none | N | P | Per-screen; `explore`, `lock`, `handover` have them; consistency not audited. |
| 360 px layout | R10 acceptance, M4.2 | N | **?** | `app.dart` caps width at 390 (`maxWidth: 390`); nothing narrower is handled explicitly. Round 2 captured 390 only. Not tested at 360. |
| Desktop layout | none | N | N | `shortcut:` in `app.dart`: centred 390 column until a desktop mock exists. Owner rejected this earlier. |
| Guest invite -> sign up -> continue | R3.6 | Y s08 | ? | Not traced end to end. |
| Web `/`, `/about`, `/console`, `/l/{token}` | R12 | landing mock separate | Y (all return 200/302 on :8210) | Built. Landing verified vs maigida-taste in `docs/ui/landing-maigida/`. |
| MCP, WhatsApp webhook | R8 | n/a | Y routes + tests `McpMaiGidaTest`, `QuoteBotTest` | Built. Not re-run. |

## Short list of real gaps (verified in code)

1. Receipt PDF is fetched and thrown away; the success snackbar is false.
2. Year-2 reminder: row stored, no sender found, and the Settings toggle is not saved.
3. No 401 handling or auth redirect anywhere in the app.
4. Evidence photo, utility bill and live video are placeholders: no camera/file/geolocator packages in `pubspec.yaml`.
5. Explore lacks city, bedroom and budget controls that R3.1 requires (model supports them).
6. Post flat has no photo field (R3.2).
7. No mock for Explore, Flat detail, Post flat; nav tabs conflict between spec and mock.
8. 360 px never exercised.

## Not checked

design.md; the Dart widget tests' content; runtime behaviour of sign-out and deep links; whether `deed_highlights.dart` text matches the server explainer; the resolver summary bullets; Year-2 renewal sender in the `packages/warden-kobo` sweeper (searched `mai-gida/app` only).
