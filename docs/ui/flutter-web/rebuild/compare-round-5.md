# Compare round 5: MaiGida Flutter app vs the 20 phones, plus on-screen checks and a click-through journey

Independent review (file name follows the conductor's brief; this is the round after fix 5, pictures in `compare-r6/`). No app code changed, nothing pushed. The reviewer wrote none of the screens.

## Deviations and unverified (read first)

1. **Build.** `public/app` rebuilt once from committed HEAD `4b6265c` (detached worktree under `.tmp/r6-wt`, `fvm flutter build web --base-href /app/`, 25 s, `TMPDIR=.tmp/t`). Old build moved to `~/.Trash/app-before-r6-<epoch>`. Worktree removed and pruned. Dev server on :8210 (`CACHE_STORE=file`) is stopped (no listener). Free disk 51 GB. `.tmp/` is not in `.gitignore` (I did not edit `.gitignore`); it is untracked and not committed.
2. **Playwright** was imported from `/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test`. Scripts are in `compare-r6/` (`capture.mjs`, `ui6.mjs`, `setup.mjs`, `journey-ui.mjs`, `s16.mjs`, `keys.mjs`). PNGs are untracked and not committed (several show real codes).
3. **Not verified:**
   - Screen 04 **"Matched" state**: the sandbox name check gave "Chinedu Eze / Not your name" for the unbanked test member (Hauwa Arbiter), so only the mismatch state was seen on screen. The Matched state was not reached.
   - Screen 11 **refund_due screen** ("Your money is coming back"): **unreachable in the app** (see finding F1). Only widget tests cover it.
   - Browse phones (9), glass phones (7) and the Explore/Filters sheet pairs were not re-run this round (not in scope). Explore E1 and the Filters sheet were captured once (`v-E1-explore.png`, `v-E2-sheet*.png`) and not compared.
   - Real device, Android back, dark mode, 1280 px, glass blur cost: not checked.
   - The 90 min budget was met (started 04:52, report written about 05:35).
4. **Rule for "1:1":** no A item. Owner rulings are not A: 3 proof paths on 05, Copy buttons and no fee total on 08, release/reject switch on 14, Lagos total 3,000,000, Filters sheet follows the browse mock, Explore text rows, password at sign-up, tab icons from the glass mock, agent-link rows on Settings.
5. **Test data I added** (dev DB `wk_dev_mai_gida`): listings 33 to 39 and about 10 lettings (`MG-KD-B75FFB`, `CECB8A`, `63A6D1` part-paid; `B07003`/`5C840A`, `927F38`/`E6E716` an overlapping pair with a `cannot_fund` refund task; `576B1B`/`2E253E` two refused drafts; `6B3F3E` the full UI journey, now `completed_released`), a Post a flat listing "R6 typed test flat" (listing 39, now locked by a tenant tap, deed `MG-KD-82ABA6`). Tenancy years are 2028 to 2100 to avoid DOUBLE_LETTING on the shared meter. Test data only.

## Headline

- **20 of 20 phones are 1:1** under the rule (round 4: 15). 04 carries an asterisk (Matched state not seen). Every remaining difference is B, C or D.
- **Fix 5 verified on screen:** "ACCESS BANK" and "Zenith Bank · ••••5678" (no double "Bank"); picture 118 px with the full house and the sun inside (10); the green check drawn on the locked button; More banks and More states sheets in the Tubali style with all states; part payment shows **STILL TO SEND ₦792,000.00** with "Total ₦1,320,000.00"; the Post a flat amounts do **not** concatenate with real keyboard input.
- **The whole money journey works by taps** (agent drafts, landlord locks, tenant pays in two parts, landlord marks keys ready, agent arrives, tenant extends, reads the codes, agent keys in the release code). The deal ended `completed_released` (read from the API after the run).
- **New problems found** (F1 to F5 below). F1 is the serious one.

### Findings

- **F1 (A/C, serious): the Transfer screen (11) is an error wall for any part-paid or refund_due tenant once another tenancy holds the flat.** The screen is fed only by `POST /lettings/{ref}/checkout`. Since fix 5 that call returns 422 `DOUBLE_LETTING` when the flat is taken, so the tenant sees "this property already holds an active letting for an overlapping tenancy." and "Try again", and nothing about the money already sent. The new `refund_due` view ("Your money is coming back", `cannot_fund`) can never appear there. Captured with a real refund_due letting (`MG-KD-927F38`, API transfer state `refund_due`, refund task ₦1,320,000 open): `v-11-refund.png`. The same wall appears for a part-payer whose flat was taken. The screen should read `GET /lettings/{ref}` (it has `transfer.state` and `refunds`) when checkout is refused, or the server should answer checkout with the refund state.
- **F2 (A, small): screen 04 mismatch state.** The chip "Not your name" is green (the colour of success) and the red "Name check: mismatch" line sits flush against the "11-digit NIN" label with no gap. The account line in the identity row wraps to two lines ("Access Bank ·" / "0041928821") because the chip is wider than "Matched". No mock for the mismatch (C), but the green chip is a realism problem (F in the realism list).
- **F3 (A): Flat detail picture is half covered.** The glass facts strip ("2 beds / Kaduna / Unverified") sits over the lower half of the 118 px picture and hides the door and windows (`v-flat-detail-locked.png`, `v-flat-after-lock.png`). Known from fix 5 deviation 4; still open.
- **F4 (C/A): Flat detail names the agent as "Landlord".** On a flat with no landlord yet the card reads "Agent Bala, Landlord · meter ••••5889, Verified".
- **F5 (C, server): the pickup window can be hundreds of days.** After arrival on `MG-KD-6B3F3E` (tenancy starting 12 Sep 2028) the tenant screen shows "Ends Tue 19 Sep, 12:00 am (Lagos time), Time left 660 days 18 h", while the copy says the tenant gets 48 h after arrival. The window seems tied to the tenancy start date, not to the arrival. Cause not checked in code.

## 1:1 table (20 phones, 390 px)

Pixel difference share (`diff.json`) is not a verdict; it is high wherever data text differs.

| Screen | 1:1 | A | B | C | D |
|---|---|---|---|---|---|
| 01 Sign up | yes | 0 | 0 | 0 | 2 |
| 02 Sign in | yes | 0 | 0 | 1 | 1 |
| 03 Verify number | yes | 0 | 0 | 0 | 2 |
| 04 Payout bank | yes* | 0 | 0 | 2 | 1 |
| 05 Verify flat | yes | 0 | 0 | 2 | 3 |
| 06 Check quote | yes | 0 | 0 | 2 | 2 |
| 07 New letting | yes | 0 | 0 | 2 | 0 |
| 08 Invite (guest) | yes | 0 | 1 | 0 | 3 |
| 09 Landlord lock | yes | 0 | 1 | 0 | 1 |
| 10 Tenant pay and hold | yes | 0 | 0 | 1 | 2 |
| 11 NIP transfer | yes (awaiting and part-paid states) | 0 | 0 | 2 | 3 |
| 12 Keys ready | yes | 0 | 0 | 0 | 1 |
| 13 Test the keys | yes | 0 | 0 | 1 | 1 |
| 14 Enter code | yes | 0 | 0 | 1 | 2 |
| 15 Report problem | yes | 0 | 1 | 0 | 1 |
| 16 Resolve dispute | yes (allocated state seen) | 0 | 0 | 1 | 1 |
| 17 Receipt | yes | 0 | 0 | 0 | 2 |
| 18 My lettings | yes | 0 | 0 | 0 | 3 |
| 19 Inbox | yes | 0 | 0 | 0 | 2 |
| 20 Settings | yes | 0 | 0 | 1 | 3 |

\* Matched state not seen, see deviation 3. Screen 11 on the seeded ref used by the old capture script (`MG-KD-757AA3`) shows the F1 error wall because that flat is now taken; I judged 11 on fresh lettings (`v-11-part.png`, `v-j3-checkout.png`).

## Per screen (A lists; B, C, D only where they changed since round 4)

No screen has an A item. Closed since round 4: "Bank Bank" on 09 and 20, picture scale on 10, "ACCESS BANK" label.

- **01, 02, 03:** as round 4 (D password at sign-up; C biometric strip "Not available in this build yet", yellow dot).
- **04:** C extra bank pills and "More banks"; C mismatch state has no mock (see F2). D typed NUBAN.
- **05:** D three proof paths (rulings). C four discos and a "Unit (optional)" field, "NIN + Bank Name Match" row inside the card. Meter text is data.
- **06:** C state chips with "More states" and the yellow "does not say how often" strip. D total ₦3,000,000.
- **07:** C second card with landlord phone, city, street, tenant phone, tenancy start date (needs the server's `CreateLettingRequest`).
- **08:** D Copy WhatsApp message / Copy link, no fee total ("Annual rent ₦1,200,000"). B headline "Agent Bala verified this house", masked meter. The picture matches the mock.
- **09:** B payout number shows only the last four. Label now reads "ACCESS BANK".
- **10:** C "In plain words" row. Picture is 118 px, full house, sun inside, as the mock.
- **11:** awaiting state matches (dark card, EXACT AMOUNT, trust strip, "I have sent ₦1,320,000"). C extra "Sandbox: no real money moves" strip. D countdown reads `23h 59m` (mock `29:45`), account Wema / "MAIGIDA HOLDS FBO" vs Providus.
- **12:** D names. **13:** C window card with Extend. **14:** D release/reject switch; C "Ask the tenant for a code" (a code must never reach the agent screen).
- **15:** B "No evidence attached / Add photo". D amount.
- **16:** C "Dispute summary / View" row. The allocated state matches the mock ("Refund to Tenant ₦1,200,000", "₦0.00 left to allocate" with a green dot, button "Settle & refund ₦1,200,000").
- **17:** D name and period. **18, 19, 20:** D nav B bar; 20 C/D "Your letting agent" row.

## Verified on screen (real signed-in captures)

| Item | Result | Picture |
|---|---|---|
| 04 identity row after picking a bank | Seen for a mismatch only: avatar "CE", "Chinedu Eze", "Access Bank · 0041928821" wrapped, chip "Not your name" (green), red "Name check: mismatch", then the NIN field. Saving shows "Enter your 11-digit NIN to save this account." Matched state not reached. A/C notes in F2. | `v-04-picked.png`, `v-04-saved.png` |
| 16 allocated state | Seen. Click the Refund row's amount, select all, type 1200000: "₦1,200,000", left to allocate ₦0.00 (green), button "Settle & refund ₦1,200,000". Not posted. | `v-16-alloc-tenant.png`, `v-16-initial.png` |
| 11 after a part payment | Seen on a fresh letting: "STILL TO SEND ₦792,000.00", "Total ₦1,320,000.00", strip "₦528,000 received, send ₦792,000 more", button "I have sent ₦792,000". Good. | `v-11-part.png` |
| 11 refund_due | **Not reachable.** The letting was created through the API (B part-pays, A locks and pays in full, B pays the rest: webhook answered `double_letting`, API `transfer.state` `refund_due`, refund task `cannot_fund` ₦1,320,000 open). On screen, the checkout route shows the F1 error wall. | `v-11-refund.png` |
| Post a flat amounts typed by keyboard | **No concatenation.** Rent: type 2000000 gives "2,000,000"; select-all (Meta+A) then 1200000 gives "1,200,000"; 12 Backspaces gives ""; retype gives "1,200,000"; Meta+A, Delete, 90000 gives "90,000". Agency, legal, caution also clean. Round 4's concatenated digits were the script's `fill('')`. | log in `ui6.mjs 4`, `v-P2-filled.png` |
| Explore empty state E3 | Seen: filter city "Zzzzville": header "0 flats", "No flats match yet", "Clear filters". The yellow WhatsApp strip below is cut by the floating dock until scrolled (D, dock design). | `v-E3-empty.png` |
| Post a flat posted state P3 | Seen: "Posted", card "All-in, Year 1 ₦1,320,000, Pending verification, R6 typed test flat, No photos", "Back to Explore". | `v-P3-posted.png` |
| Caretaker switch in Settings | Seen (Landlord Ngozi, "Your letting agent" sheet): Agent / Caretaker segmented control, note "A caretaker hands over the keys and enters the code, on a ₦0 fee. They need a verified bank account.", phone field, "Invite my caretaker". The bottom nav draws over the lower edge of the sheet (A, small). | `v-caretaker-2.png` |
| My lettings error state | Seen with `GET /lettings` blocked in Playwright: header "Could not load your holds", "Could not reach MaiGida. Check your connection and try again.", Try again. Plain and on style. | `v-holds-error.png` |
| More banks sheet | Seen, restyled: grab handle, serif "Choose your bank", brown search box, small-caps "BANKS", row cards. Good. | `v-sheet-banks.png` |
| More states sheet | Seen: all states from Abia, each row with "MaiGida default rule, not state law" (Abuja has no second line). Good. | `v-sheet-states.png` |
| Check glyph on a locked flat | Seen drawn: "Locked · landlord signs next ✓" on a green button, a LOCKED stamp on the picture and "Locked · deed MG-KD-82ABA6 drafted". | `v-flat-after-lock.png` |
| Picture scale, 10 and Flat detail | 10: 118 px, full house, sun inside (`v-10-deed-part.png`). Flat detail: same size, but the glass facts strip covers the lower half (F3). | `v-flat-detail-locked.png` |

## Journey, clicked in the app UI (`journey-ui.mjs`, letting `MG-KD-6B3F3E`)

Only the bank transfer is a script call (a signed webhook), because money in cannot be tapped. Everything else is a tap or key press in a real browser session of the Flutter build.

| Step | Result |
|---|---|
| 1 Agent (08030000003) opens New letting: types rent, landlord phone, city, street, tenant phone by keyboard; taps the date field; the Material picker opens on 12 Dec 2026; the pencil switches to typed entry; types 09/12/2028; OK; taps "Send to landlord to lock" | **Worked.** Result strip "Draft ready, fees pass the state rule pack, Deed MG-KD-6B3F3E · total hold ₦1,320,000", button "Go to My Lettings". A date typed as 03/15/2089 was refused "Out of range." (limit now + 2 years, good). Note: typed entry is month first (mm/dd/yyyy). |
| 2 Landlord (08030000002) opens the Lock screen, taps "Lock account & approve" | **Worked.** Button turns green "Account locked · Ready for tenant ✓", stamp LOCKED. |
| 3a Tenant (08030000001) opens the deed, taps "Continue to bank transfer" | **Worked.** Awaiting card, EXACT AMOUNT ₦1,320,000.00, "I have sent ₦1,320,000". |
| 3b 40% arrives (webhook), tenant reopens the screen | **Worked.** STILL TO SEND ₦792,000.00. |
| 3c Tenant taps "I have sent ₦792,000" | **Worked** (screen stays, button reads "Check my transfer"). |
| 3d Rest arrives (webhook) | Deal funded; My Lettings loads. |
| 4 Landlord opens Keys Ready, taps "Mark keys ready for inspection" | **Worked.** Reads "Keys marked ready ... stays in the hold until the tenant tests the keys", button greyed "Keys already marked ready". |
| 5 Agent opens the keypad, taps "The keys are at the flat" | **Worked.** The keypad appears ("Ask the tenant for a code"). |
| 6a Tenant opens Test the keys | **Worked.** Window card, three checks, Release and Reject codes. |
| 6b Tenant taps "Extend by 48 hours" once | **Worked.** Pill "Extended once". Window shows 660 days (F5). |
| 7 Agent taps "Release code" and keys the four digits on the on-screen keypad | **Worked.** "Released · Both paid, ₦1,200,000 to Landlord · ₦120,000 to You". API afterwards: `deal_state: completed_released`, `transfer.state: paid`. |

Broke or surprised in the journey: nothing broke by taps. Surprises: the step labels in the script (`Pick the date`) are not clickable by text (the field's accessibility label is "Tenancy starts: not chosen", I clicked by position); the first key typed right after a click can be lost if typed in under about 0.5 s (script timing, reproduced once in the sign-in field, not reproduced with a pause); F1 and F5.

Also seen while setting up with the API (not by tap): two drafts for the same flat and dates (`MG-KD-2E253E`, `MG-KD-576B1B`) both returned 422 DOUBLE_LETTING at the lock in one run; in another run, the order "B locks, checks out, part-pays; A drafts, locks, checks out and pays in full; B pays the rest" worked and ended in the refund task. I did not prove whether the first case was a clash with an older test letting on the shared meter or a real deadlock between two drafts. Worth one test.

## Realism pass: Kaduna tenant, mid-range Android, mobile data

Things that look right but would not work (or mislead) in real life:

1. **A tenant whose money was taken meets an error wall** (F1). The most frightening moment (money sent, flat taken) shows no money and no refund line.
2. **The "Not your name" chip is green** on 04 (F2) and "Name check: mismatch" gives no next step. A real landlord seeing a mismatch needs "Use the account in your own name".
3. **Dates are typed month first** in the date picker (`mm/dd/yyyy`). Nigerians write day first; 04/05/2027 would be taken as 5 April, not 4 May, with no warning. Only the 2-year range limit protects the user.
4. **Pickup window length** (F5): if the window follows the tenancy start, an agent arriving early gives a tenant weeks of "time left" while the copy says 48 h, and the landlord's money stays held for that time.
5. **My lettings rows are identical** ("Barnawa GRA, Kaduna · ₦1,320,000 · Tenant", status "Lock bank") with no tenancy date, unit or other name. A tenant or agent with two lettings in the same estate cannot tell them apart. "Lock bank" on a tenant's row is a landlord action, not the tenant's.
6. **Codes need a live connection.** The codes screen is fetched when opened; a tenant standing inside a flat with weak mobile data and a failed request sees the generic "Could not reach MaiGida" with no cached codes. (Not tested offline.)
7. **Flat detail says "Landlord" for the agent** (F4) on a flat with no landlord yet.
8. **The countdown `23h 59m`** on the transfer screen is a 24 h account. Nigerian bank apps and POS agents often move money over 2 or 3 attempts across a day; fine for a part payment, but the screen gives no hint what happens at zero (not tested).
9. **Biometric strip** says "Not available in this build yet" on every sign-in: honest, but permanent noise on a mid-range phone that has a fingerprint reader.
10. **Explore dock** (two big buttons) covers about a quarter of a 360 px-high viewport, and the empty-state card's WhatsApp strip sits behind it. On a 5.5 inch phone with the keyboard open the dock may cover the input.
11. **Quote check** assumes a yearly rent unless the quote says otherwise (the yellow strip is good); many Kaduna agents quote per year but some per month. The strip handles it only if the tenant reads it.
12. **Real SMS and real bank accounts do not exist** (sandbox, honest strip on 11). Nothing here proves a real NIP transfer, a real BVN/NIN match or a real SMS arrival time.

## Not checked

The Matched state on 04, the refund_due screen (unreachable), browse and glass phones, a real device, 1280 px, dark mode, offline behaviour, and the F5 and double-draft causes in server code. Risk: F1 is a money-moment bug that tests did not catch because the widget test feeds the screen a refund state the real endpoint never returns.
