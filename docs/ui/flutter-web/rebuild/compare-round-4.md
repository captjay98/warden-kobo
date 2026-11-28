# Compare round 4: MaiGida Flutter app vs the 20 phones, 9 browse phones and 7 glass phones

Independent review. No app code changed, nothing pushed. The reviewer wrote none of the screens.

## Deviations and unverified (read first)

1. **Budget overrun.** The 90 min budget was exceeded: one shell call (a `find /` for Playwright) stalled for about 90 min and a watchdog ended the turn. No work was lost.
2. **Capture tooling.** `e2e/node_modules` is gone. I did NOT run `bun install` (the conductor's note arrived after the captures already worked). I imported Playwright from `/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test` (it drives the cached chromium-1255) by changing one import path in copies of the round 3 scripts. Nothing was installed.
3. **Build.** `public/app` was rebuilt from committed HEAD `a053ee7` (detached worktree `/tmp/mg-r4-wt`, `flutter build web --base-href /app/`, 27 s). The old build went to `~/.Trash/app-before-r4-<epoch>`. The worktree is removed and pruned. The dev server I started on :8210 (with `CACHE_STORE=file`) is stopped (no listener left). Free disk 50 GB.
4. **Rule for "1:1 yes" in this round:** no A difference. B, C and D are listed but allowed. (Round 3 also excluded B; the B classes here are sample-data only.)
5. **Not driven / not verified:**
   - Screen 04: no bank was picked in the capture, so the identity row ("Matched") was not compared. Screen 16: only the initial (unallocated) state was captured; the allocated state is as in round 3.
   - Browse E3 (empty state), P2 and P3: my script's clicks and typing did not reproduce the mock states. The Post-a-flat amount fields showed concatenated digits ("2,000,001,200,006", "1,200,000,120,000") after `fill('')` plus typing. I could not tell whether that is a script artefact or an app bug (the field may keep old digits when cleared). Treat as **possible A, unproven**.
   - Glass blur cost, real device, Android back, dark mode, focus and pressed states, 1280 px.
   - My lettings error state and the caretaker switch (`agents-role-caretaker` in `agent_links_card.dart`) were NOT captured. Judged from code only.
   - The journey was run over the HTTP API (the same endpoints the app calls), not by clicking every screen. Browser captures cover: tenant My lettings, deed screen, the part-payment checkout strip, the Bank "More banks" sheet and the "More states" sheet.
6. **Sandbox data I changed:** listings 25 to 29 and about 8 lettings (`MG-KD-387CAB`, `659E86`, `01DF2A`, `D40F9E`, `B0E007`, `7A7B95`, `ED8278` and two later ones in the final runs), made by the journey script for agent 08030000003. Browse D2 locked listing 23 (`MG-KD-345B0C`). Some are funded or released with far-future tenancy dates (I randomised the year to avoid DOUBLE_LETTING, see journey). Test data only.
7. Pictures are in `docs/ui/flutter-web/rebuild/compare-r4/` (untracked, PNGs ignored; 13 and 14 show real codes, never commit). Scripts: `capture.mjs`, `browse/capture.mjs`, `glass/capture.mjs`, `journey.mjs`, `ui.mjs`, `nm.mjs`.

## Headline

- **15 of 20 phones are 1:1** (round 3: 11): 01, 02, 03, 04*, 06, 07, 11, 12, 13, 14, 15, 16*, 17, 18, 19 (* = see unverified). Not 1:1: **05, 08, 09, 10, 20**.
- **My lettings and the deed screen load** with a real signed-in capture (tenant Amina: 24 rows with totals, deed screen with picture, split bar and landlord strip). They are no longer stuck.
- **New A bugs found:** "Access Bank **Bank**" and "Zenith Bank **Bank**" (09 and 20); "✓" drawn as an empty box on the locked button (browse D2); the flat/deed picture is drawn bigger than the mocks (10, D1, D2, glass 10 and glass flat detail).
- **Server findings from the journey:** three 500s where a 4xx is right (see journey), and a DOUBLE_LETTING refusal on the second transfer after a part payment was already taken.

## 1:1 table (20 phones, 390 px)

| Screen | 1:1 | A | B | C | D |
|---|---|---|---|---|---|
| 01 Sign up | yes | 0 | 0 | 0 | 2 |
| 02 Sign in | yes | 0 | 0 | 1 | 1 |
| 03 Verify number | yes | 0 | 0 | 0 | 2 |
| 04 Payout bank | yes* | 0 | 0 | 1 | 1 |
| 05 Verify flat | no | 1 | 0 | 2 | 2 |
| 06 Check quote | yes | 0 | 0 | 2 | 2 |
| 07 New letting | yes | 0 | 0 | 2 | 0 |
| 08 Invite (guest) | no | 2 | 1 | 0 | 1 |
| 09 Landlord lock | no | 1 | 1 | 0 | 1 |
| 10 Tenant pay and hold | no | 1 | 0 | 1 | 2 |
| 11 NIP transfer | yes | 0 | 0 | 1 | 3 |
| 12 Keys ready | yes | 0 | 0 | 0 | 1 |
| 13 Test the keys | yes | 0 | 0 | 1 | 1 |
| 14 Enter code | yes | 0 | 0 | 1 | 1 |
| 15 Report problem | yes | 0 | 1 | 0 | 1 |
| 16 Resolve dispute | yes* | 0 | 0 | 1 | 1 |
| 17 Receipt | yes | 0 | 0 | 0 | 2 |
| 18 My lettings | yes | 0 | 0 | 0 | 3 |
| 19 Inbox | yes | 0 | 0 | 0 | 2 |
| 20 Settings | no | 1 | 0 | 1 | 3 |

Class meaning this round: **A** app is wrong and fixable now; **B** sample data differs; **C** needs server data or has no mock; **D** deliberate with a cited spec rule or owner decision (password at sign-up, 3 proof paths, release/reject switch on 14, Lagos total 3,000,000, tab icons from the glass mock, extra rows on settings for agent links).

## Per screen

### 01 Sign up
- D Extra Password field (owner: password at sign-up). Card sits higher because of it.
- D Typed name/phone differ from the mock text only in the phone digits shown.

### 02 Sign in
- C Biometric strip reads "Not available in this build yet" (no `local_auth`), mock "ready". Yellow dot instead of green.
- D Password dot count.

### 03 Verify number
- D Phone and SMS code digits. Everything else matches.

### 04 Payout bank
- C Nine bank pills plus "More banks" sheet (realistic; the mock shows four).
- D Typed NUBAN.
- Not compared: identity row (no bank selected in the capture).

### 05 Verify flat
- A Extra pills "Use a utility bill instead" and "Use a live video instead". Still no cited rule (as rounds 2 and 3).
- C Four discos and a "Unit (optional)" field (the mock has three discos, no unit).
- C Extra "NIN + Bank Name Match" row sits inside the card, the mock has it on a row of its own.
- D Holder name and address text.

### 06 Check quote
- C Extra state chips with "More states" above the textarea (the mock has none).
- C Extra yellow strip "The quote does not say how often the rent is paid..." (no mock, see no-mock list).
- D Total ₦3,000,000 vs ₦2,750,000 (owner: Lagos total 3,000,000).
- D Rows, chips, savings line and caption match.

### 07 New letting
- C Second card (landlord phone, city, street, tenant phone, dates) and "More states" chip, which pushes the content to the top instead of bottom-aligned.
- C Extra card needed by the server (`CreateLettingRequest`).

### 08 Invite (guest)
- A Label reads "Annual rent ₦1,200,000"; the mock says "Annual rent + 10% fee ₦1,320,000". The 10% fee total is not shown (round 3 had this too).
- A Extra "Copy WhatsApp message" and "Copy link" links under the caption. No rule found.
- B Headline "Agent Bala verified this house" vs "Alhaji Musa Bello"; meter shown as `••••••5889` vs the full meter.
- D Tag "…Barnawa GRA, Kaduna".

### 09 Landlord lock
- **A "ACCESS BANK BANK" on the payout card** (the bank name already ends in "Bank" and the label adds "BANK"). New this round (round 3 did not show it).
- B Payout number `•••• •••• •••• 8821` vs `0041 •••• •••• 8821` (`/me` gives the last four).
- D Name "Landlord Musa".

### 10 Tenant pay and hold
- **A Picture is drawn about 190 px tall and enlarged: the house is cropped and the sun is cut off at the right edge** (mock: about 130 px, full house, sun inside). The same drawing is in the glass phone, where the full house shows. Also the card is not bottom-aligned the same way (the page scrolls under the glass dock).
- C "In plain words" row (MG-R9.3c).
- D Landlord name, tag case "2-bed flat".

### 11 NIP transfer
- C Second strip "Sandbox: no real money moves" (`product.md`).
- D Header countdown is `16h 25m` for the seeded account (the mock: `29:45`); account Wema/"MAIGIDA HOLDS FBO" vs Providus/"MaiGida Escrow / Barnawa"; digits.
- Also seen, see journey: after a part payment the strip reads "₦528,000 received, send ₦792,000 more" and the button "I have sent ₦792,000", but the dark card still says "EXACT AMOUNT ₦1,320,000.00". Not wrong (the account is the same), but two amounts on one screen; no mock.

### 12 Keys ready
- D Tenant name "Tenant Amina", flat text. Strip no longer wraps (round 3 A closed).

### 13 Test the keys
- C Extra "Pickup window / Ends / Time left / Extend by 48 hours" card above the checks (no mock).
- D Code digits.

### 14 Enter code
- D Release code / Reject code switch (owner decision).
- C "Ask the tenant for a code" instead of "Tap 4829 or 7314" (`boundary.md`: a code must never reach the agent screen).

### 15 Report problem
- B Evidence row "No evidence attached / Add photo" vs "Evidence photo attached / Ready".
- D Amount ₦1,650,000 vs ₦1,320,000.

### 16 Resolve dispute
- C Extra "Dispute summary / View" row.
- D Initial state: app shows a disabled "Settle this split" with ₦1,200,000 left to allocate; the mock shows the allocated state. Allocated state: see round 3 (not re-driven).

### 17 Receipt
- D Name, period (`Jan 2033-Dec 2033`, sandbox clock), renewal month. Layout matches.

### 18 My lettings
- D Bottom bar is nav B from the glass mock (owner decision), not the flat four-label bar drawn in the 20-phone mock. Header pill "3 Active", rows and totals are data.

### 19 Inbox
- D Same bar. Items are data. The "Mark all alerts read" button position matches.

### 20 Settings
- **A "Zenith Bank Bank · ••••5678"** (duplicate "Bank", same cause as 09).
- C "Your letting agent" row (D by owner decision for agent links; the row itself is justified).
- D Name, bank, meter, nav B bar.

## Browse phones (`mai-gida-browse.html`, 9)

Pairs: `compare-r4/browse/pair-*.png`.

| Phone | Same? | Notes |
|---|---|---|
| E1 Explore | no | D 15 Kaduna flats, all pending, vs 24 flats; the mock opens with a Verified row. A: titles wrap to two lines at 390 px ("2-bed flat, Barnawa GRA"), row pitch differs. The Post a flat dock now floats over the list and the nav bar sits lower (glass/nav B, D). |
| E2 Filters sheet | no | D sheet opened with nothing chosen. C "More states" chip. B "4+" sends exactly 4 (server matches exactly; known from the browse report). A (carried): inputs are 46 px, the mock 40. |
| E3 Empty | unverified | Script did not reach the empty state (showed Lagos with 2 flats). Covered only by widget tests. |
| D1 Detail, verified | no | D flat is Pending (no verified flat in DB). A: picture bigger than the mock (house cropped, sun cut). C: facts strip "2 beds / Kaduna / Unverified" is glass-mock style (see glass 4). B: legal fee and caution ₦0, agency "(10% cap)" label missing; masked meter wraps over two lines. |
| D2 Locked | no | **A: the "✓" in "Locked · landlord signs next ✓" is drawn as an empty box (missing glyph in the font)**; also the picture (as D1). |
| D3 External | no | D Lagos flat, so the red strip is the Lagos ban message with the line "Lagos law caps this fee", which reads oddly for a ban (A, wording). B "(12.5%)" label and "Source: Jiji" vs "WhatsApp agent group". |
| P1 Post a flat | no | A input height (46 vs 40), "More states" chip (C), photos dashed tile is lighter than the mock's dashed outline (A, small). |
| P2, P3 | unverified | See deviation 5. Posted card (P3) was not reached. |

## Glass phones (`mai-gida-glass.html`, 7)

Pairs: `compare-r4/glass/pair-g1.png` to `g7`. Glass states captured with motion allowed; g7 with reduced motion (solid fallback).

| Phone | Same? | Notes |
|---|---|---|
| g1 Nav B, My lettings | yes (layout) | Zankwaye stitch, peak, thin glyphs and unread dot match the mock. D rows/data (the mock has 7 rows). The mock's primary button sits under the list; in the app it floats over the bar's top line, same as the mock's nav phone. |
| g2 Nav B, Inbox | yes | Peak and underline match; mock has an unread dot on the Inbox glyph and pill "2 Unread", the app account has none (D). |
| g3 Glass 10 | no | A picture: app shows the house enlarged and the sun cut; glass tag over the picture is there. A: the mock's extra rows below the split bar ("Kaduna · 10% agency cap", "Landlord bank locked" checklist rows, caption "Held by MaiGida. Nothing moves until you say so.") are not in the app screen at this scroll position; the app shows "In plain words" instead (C). Sticky glass dock matches. |
| g4 Flat detail | no | A picture scale. C photo counter "1 / 5" missing (no photos on the API); facts strip shows "2 beds / Kaduna / Unverified" vs "2 beds / 2 baths / 96 m² / Gated" (needs baths, area, gated from the server). Dock and "Back to Explore" match. |
| g5 Explore | no | **A/C: the mock's Explore is picture cards (house drawing, tags over the photo, price at the foot). The app still shows the text rows with a house icon.** The glass tags over photos are therefore not built on Explore. |
| g6 Filters sheet | no | D The two mocks disagree: the glass sheet (Town Kaduna/Abuja/Kano, Bedrooms Any/1/2/3+, yearly budget two fields, "Clear filters" button) differs from the browse sheet (State/City/Bedrooms/Max all-in/Verified only). The app follows the browse sheet. The glass blur behind the sheet is visible. Owner should pick one. |
| g7 Flat detail, solid fallback | yes (layout) | Solid dark facts strip and solid dock as in the mock. Same picture scale and data differences as g4. |

## Surfaces with NO mock

Judged for the Tubali system (cream card, brown stitch, serif titles, mono numbers) and for use by a Kaduna tenant, landlord, agent or resolver on a mid-range Android on mobile data.

| Surface | Tubali fit | Realism | Verdict |
|---|---|---|---|
| Bank "More banks" sheet | **Weak.** Plain Material list: default sans with letter spacing, no mono, no Tubali row cards, grey hover. Search box has the brown outline. Group labels ("Fintech", "Microfinance bank") are grey small text. | Strong: real banks (Access, GTBank, Zenith, UBA, First, Opay, Moniepoint, Palmpay, MFBs, Carbon, CEMCS). Search works. | Usable; restyle rows (A). |
| More states sheet | OK shape, same plain list. | **Weak: it lists only Abuja, Kaduna, Lagos, the same three as the pills.** "More states" opens nothing more. | A/C: hide the chip until the server returns more than three states. |
| More states chip on 06, 07, Filters, Post a flat | Matches the pill style. | Misleading while only three states exist. | Same as above. |
| Caretaker switch (agent links card, Settings) | Not captured; in code a segmented Agent / Caretaker control in the Tubali pill style. | A letting without an agent needs a caretaker (checkout refuses with `no_caretaker`); the checkout screen gives "Ask the landlord to name a caretaker, then try again." Realistic for Kaduna GRA flats. | Unverified visually; wording OK from code. |
| Part-payment strip on 11 | Matches (green dot, bold line, grey detail). Captured. | Good: "₦528,000 received, send ₦792,000 more. Send the rest to the same account. Your rent is held only when the full amount is in." Real tenants send in two transfers. Weakness: card still says EXACT AMOUNT ₦1,320,000.00. | Keep; show the remaining amount on the card (A, small). |
| Window card with Extend button on 13 | Fits (cream card, stitch, brown 50 px button). Captured. | Good: Lagos time, "1 day 16 h left", one extension of 48 h (the API refuses a second one with `already_extended`). The button is big and above the checks, so it pushes the codes down. | Keep. |
| Unclear quote strip on 06 | Fits (yellow dot strip). Captured. | Good wording ("We read it as a yearly rent. If it is per month, the numbers are wrong."). A WhatsApp agent often says "per month". | Keep. |
| Error state of My lettings | Not captured (the server was healthy; stopping it would have broken the other captures). | From code only. | Unverified. |
| Explore, Flat detail, Post a flat | See browse table. | Realistic fields (rent, agency, legal, caution, meter) and honest note that photos are names only. | See browse table. |
| Sandbox / "In plain words" strips | Fit. | Honest. English, Hausa or Pidgin row is a good fit for Kaduna. | Keep. |

## Journey (API, one new letting per run)

Script: `compare-r4/journey.mjs`. Members: agent 08030000003, landlord 08030000002, tenant 08030000001. Last full run reached `completed_released`.

| Step | Result |
|---|---|
| 0 Agent posts a listing naming the landlord by phone | worked (201) |
| 1 Agent drafts the letting for the tenant | worked (201, ref `MG-KD-…`) |
| 2 Landlord locks (`landlord-lock`) | worked (200) |
| 3 Tenant checkout | worked: own account, ₦1,320,000, 24 h expiry; strip "awaiting" |
| 4a Tenant part payment (40%, signed webhook) | worked: `partial`, ₦528,000 received, ₦792,000 remaining; tenant screen shows it (captured) |
| 4c Rest paid | worked **once**: deal `funded`. Earlier runs **failed** with 422 `DOUBLE_LETTING` ("this property already holds an active letting for an overlapping tenancy") at this second transfer because earlier test lettings overlapped; the first part payment had already been taken. |
| 5 Landlord marks keys ready (`flat-ready`) | worked; deal `dispatched`. The route names are the reverse of the UI words: `flat-ready` is the landlord's "Keys ready", `keys-ready` is the arrival step. |
| 5c Arrival (`keys-ready`) | landlord gets 403; **agent** gets 200; deal `arrived`, pickup window opens, `can_extend: true` |
| 6a Tenant extends 48 h | worked; `extended: true` |
| 6b Second extend | correctly refused 422 `already_extended` |
| 8 Tenant reveals codes | worked (release and reject, 4 digits each; not printed) |
| 9 Agent submits the release code (`code`, `kind`, `key` all required) | worked; deal `completed_released` |

Broke or surprised:
- **Server: three 500s where a 4xx belongs.** `keys-ready`, `flat-ready` and `codes/reveal` on an unfunded letting return 500 `RuntimeException: letting … has no funded deal`; `keys-ready` called by the agent while the deal is `funded` returns 500 `IllegalTransitionException: Event 'arrive' is not allowed from state 'funded'`. Wrong order from a stale screen would show the generic error. Class C (server).
- **Server: DOUBLE_LETTING arrives at the second transfer.** A tenant can pay a part payment into the account before the overlap check refuses the funding. What happens to the ₦528,000 afterwards was not checked (it should become a refund task per `VirtualAccountService`). Class C, worth an owner look.
- The pickup window end date is far in the future in my runs only because I randomised the tenancy start year to avoid DOUBLE_LETTING.
- The journey was not clicked through the app screens end to end (see deviation 5).

Skipped or not checked: allocated state of 16, 11 at zero, E3/P2/P3, the My lettings error state, any device, and widths other than 390. Risk: the new A bugs ("Bank Bank", tofu check, picture scale) were each seen in one capture only.
