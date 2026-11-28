# Fix 6 (Flutter): money state on 11, 04 mismatch, flat detail, rows, day-first dates, codes retry

Only `mai-gida/mobile` changed. Local commits, nothing pushed. `fvm flutter test`: 210 pass, `flutter analyze lib` clean (3 info/warning in tests, one old: duplicate import in `nip_transfer_test.dart`). Kiro has not verified these claims.

## Deviations and unverified (read first)

1. **Mistake: I ran `git stash` once** (to look at a clean tree), then `git stash pop` seconds later. The server worker's tracked files were out of the tree for those seconds. The pop succeeded with no conflict, and its files (`LettingController.php` etc.) were back. Check `mai-gida/app` once if the server worker saw a odd write in that window.
2. **F4 needs a server field that does not exist.** `fix-6-server.md` has no listing role. The app now reads `verified.role` (`landlord`, `agent`, `caretaker`). Without it (today, every listing) the strip reads "Listed by this member · meter ••••5889" and no longer says "Landlord". With `role: agent` it reads "Listed by Agent Bala" and "Landlord not yet linked". Real landlords lose the word "Landlord" until the server sends `role`.
3. **Item 6 rows:** the role word ("Tenant") is gone from the sub-line (the server's `next_action` carries it). The `next_action` chip wraps to 2 lines, max 108 px, then ellipsis: "Waiting for the tenant to test ..." is cut on screen. The place and unit title is also cut with "..." on 390 px ("Barnawa GRA, Kaduna ..." hides "Flat b24c"). The sub-line shrinks to fit. Row pitch is 73.8 (mock 73.5), tested within 0.6. A better layout needs a design decision (shorter labels from the server, or a third line).
4. **Item 10:** the empty state's WhatsApp strip was already reachable clear of the dock by 8 px or more when scrolled (test, 360 x 640), so I added no body padding. The real fault was the keyboard: the tab bar's height stayed as a gap above the dock. Fixed in `TubaliAppShell`. A raw "last card hidden" case with real listings was not tested: the test font (Ahem) overflows the listing row at 360 px, which is a test font effect.
5. **Item 1:** the app recovers from any 422 on checkout by reading `GET /lettings/{ref}` `transfer`. The server also now answers checkout 200 for money-in cases (`status: expired`, no account to pay into). Both paths are tested. The widget test uses the server's real `transferStatus` keys and the real 422 envelope shape, copied from `VirtualAccountService.php` and `fix-6-server.md`, not a live response. The refund_due screen was not seen on screen (no live letting in that state this round).
6. **Item 2:** `next_step` is read from the resolve reply. The 422 `error.fields.next_step` on save is not parsed separately: `error.message` is already that sentence.
7. **Item 3:** the facts strip is 26 px (bottom 4 px) on the 118 px picture, not the mock's 190 px tall picture. Not compared against g4 on screen.
8. **Item 9:** the strip is removed, not hidden by a flag (`shortcut:` comment in `sign_in_screen.dart`). On screen the card is now shorter (compare 02: the mock still has the biometric row, so the pixel diff grew by that row).
9. **Item 11:** `useRootNavigator: true` on the Settings sheets only. The chip-picker sheets (Post a flat "More states") were not changed or checked.
10. **Not done:** no on-screen capture of 04 (mismatch, capture ran but I did not view it), 11, flat detail, codes retry, caretaker sheet. Only 02 and 18 were looked at (`compare-r6/sbs-02.png`, `sbs-18.png`, untracked). Not checked: real device, 360 px on screen, offline codes with a real network cut.
11. Build and server: `public/app` rebuilt once from HEAD (37 s, `TMPDIR=.tmp/t`), old build in `~/.Trash/app-before-fix6-<epoch>`. Dev server on :8210 (`CACHE_STORE=file`) stopped, no listener. Free disk 50 GB.

## What changed

| # | Change | Files | Test (red first, mutation-checked) |
|---|---|---|---|
| 1 | Refused checkout (422) or a 200 with a closed account shows STILL TO SEND or "Your money is coming back" from the letting's `transfer`; no error wall | `checkout_repository.dart`, `virtual_account.dart`, `nip_checkout_screen.dart` | `nip_money_state_test.dart` (4 tests, fake HTTP adapter) |
| 2 | "Not your name" chip and avatar red, 8 px above the "Name check" line, account line one row (shrinks), `next_step` shown | `proof_parts.dart`, `bank_kyc_screen.dart`, `verification_models.dart` | `verification_screens_test.dart` |
| 3 | Facts strip 26 px | `pay_parts.dart` | `flat_detail_glass_test.dart` |
| 4 | No "Landlord" label without `role` (see 2 above) | `flat_detail_screen.dart`, `quote_models.dart` | `explore_screens_test.dart` |
| 5 | Window card shows `window.label_en`; "48 h after arrival" copy removed from keys-ready and keypad; only the button says 48 hours | `window_card.dart`, `letting_view.dart`, `keys_ready_screen.dart`, `agent_keypad_screen.dart` | `window_card_test.dart` |
| 6 | Rows: `unit_label`, "from 12 Dec 2026", `next_action` chip | `my_holds_screen.dart`, `tubali_rows.dart`, `mock_parts.dart`, `letting_view.dart` | `holds_rows_test.dart` |
| 7 | en_GB locale (typed entry dd/MM/yyyy); `dayFirst` for all dates; picker range uses the injectable clock | `app/locale.dart`, `app.dart`, `core/format/day_first.dart`, `agent_draft_screen.dart` | `day_first_date_test.dart`: 04/05/2027 is "4 May 2027" |
| 8 | Failed codes fetch: "Codes need a connection. Move to a place with signal and try again." plus Try again | `key_handover_screen.dart`, `handover_parts.dart` | `codes_retry_test.dart` |
| 9 | Biometric strip removed from sign-in | `sign_in_screen.dart` | `auth_screens_test.dart` |
| 10 | No tab-bar gap above the dock while the keyboard is open | `tubali_shell.dart` | `explore_keyboard_test.dart` (full app), `explore_dock_test.dart` |
| 11 | Settings sheets above the bottom nav | `settings_screen.dart` | `explore_keyboard_test.dart` |

Commits: `git log dd7db92..HEAD -- mai-gida/mobile` (13).

Skipped or untested: chip-picker sheets, `underpaid` money card on screen, role from the server (item 4).
