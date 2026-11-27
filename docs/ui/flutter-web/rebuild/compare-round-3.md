# Compare round 3: MaiGida Flutter app vs the 20 phones in `docs/ui/mocks/mai-gida.html`

Independent review. No app code changed, nothing pushed. The reviewer wrote none of the screens.

## Method

- App: `mai-gida/public/app`, HEAD `96314b1` (commit 23:33:51). The build is dated 23:33:33, 18 s before the commit, so I checked that it contains the 96314b1 strings (`The last account expired`, `caution_deposit_refused`: both found in `main.dart.js`) and did not rebuild. `git status` shows no tracked mobile file modified. Free disk about 10 GB. No APK.
- Capture: same as round 2 (`compare-2/capture.mjs`, copied to `compare-3/`): Playwright chromium, 390x812, DPR 1, reduced motion, fonts ready, pointer parked. Each app state driven through the app as the member named per screen. Pictures in `docs/ui/flutter-web/rebuild/compare-3/` (untracked, never commit: 13 and 14 show real codes): `mock-NN`, `app-NN`, `sbs-NN` (mock | app | diff). Extra states: `app-16.png` (amount typed), `app-11f.png` (fresh account), `app-u18/u19/u20.png` (member with one unread), `app-18t/19u/20t.png`.
- Classes as in round 2: A fixable in Flutter, B needs backend data, C deliberate and justified, D seed data or state, E open owner decision.
- "1:1 yes" means no A, B or E difference on that screen (C and D are allowed). This is the rule round 2 used (13 and 19 had only D).
- Side effects on the local sandbox DB: member `08035555503` registered (for the unread state; password `maigida-local-1`), screen 03 registered one more random `08035xxxxxx` member, letting `MG-KD-61ABDD` was landlord-locked by `08030000003` and tenant `08030000001` called checkout on it (to get a fresh virtual account with `expires_at`). Checkout on `MG-KD-5E8892`, `EECDC9`, `EC8E20`, `872AF7`, `C22995`, `AA576C`, `2F545A` and `MG-LA-C8D376` returned their existing accounts (all `expires_at: null`).

## Result

**11 of 20 screens are 1:1: 01, 02, 03, 04, 07, 10, 11, 13, 18, 19, 20.** (Round 2: 2 of 20.)

| Screen | 1:1 | A | B | C | D | E |
|---|---|---|---|---|---|---|
| 01 Sign up | yes | 0 | 0 | 1 | 0 | 0 |
| 02 Sign in | yes | 0 | 0 | 1 | 1 | 0 |
| 03 Verify number | yes | 0 | 0 | 0 | 2 | 0 |
| 04 Payout bank | yes | 0 | 0 | 2 | 3 | 0 |
| 05 Verify flat | no | 1 | 0 | 1 | 2 | 0 |
| 06 Check quote | no | 1 | 0 | 1 | 0 | 0 |
| 07 New letting | yes | 0 | 0 | 1 | 0 | 0 |
| 08 Invite (guest) | no | 2 | 2 | 0 | 1 | 0 |
| 09 Landlord lock | no | 0 | 1 | 0 | 1 | 0 |
| 10 Tenant pay and hold | yes | 0 | 0 | 1 | 2 | 0 |
| 11 NIP transfer | yes | 0 | 0 | 1 | 3 | 0 |
| 12 Keys ready | no | 1 | 0 | 0 | 2 | 0 |
| 13 Test the keys | yes | 0 | 0 | 0 | 1 | 0 |
| 14 Enter code | no | 1 | 0 | 1 | 0 | 0 |
| 15 Report problem | no | 0 | 1 | 0 | 1 | 0 |
| 16 Resolve dispute | no | 1 | 1 | 1 | 1 | 0 |
| 17 Receipt | no | 1 | 0 | 0 | 3 | 0 |
| 18 My lettings | yes | 0 | 0 | 0 | 4 | 0 |
| 19 Inbox | yes | 0 | 0 | 0 | 3 | 0 |
| 20 Settings | yes | 0 | 0 | 1 | 3 | 0 |

## Round 2 items re-judged

- **S1 button label weight: closed.** Label is 15/700 as the mock `.cta`. Label widths match (01: 165 px in both). Light-pixel count inside the 50 px button, mock vs app: 01 546/697, 02 432/532, 03 353/454, 04 567/723, 05 484/605, 06 626/802, 07 509/653, 08 651/865, 09 501/629, 10 556/708, 11 520/645, 12 663/841, 17 702/868, 18 615/744. The app now has 1.21 to 1.33 times the mock's ink (round 2: 0.70), so it is not lighter. The excess is most likely Skia's heavier anti-aliasing at the same weight; not proven. Not counted.
- **S2 naira in button labels: closed.** "I have sent ₦1,320,000" (11, and ₦990,000 on another letting) and "Freeze ₦1,650,000 & open dispute" (15) draw the sign.
- **S3 Inbox tab dot: closed.** The tenant `08030000001` has nothing unread any more (inbox shows no dot, no pill), so I registered `08035555503`: Inbox shows "1 Unread" pill, brown dot, bold title, and the tab dot sits at the same place as the mock (x 169, y 759 to 760) on 18 and 20 (`app-u18.png`, `app-u19.png`, `app-u20.png`).
- **S4 dock caption 1 px lower (05, 06):** the caption now sits at the same y as the mock on both (strip and button rows line up in the sbs pictures).
- **03:** header shows `0803 570 2572` with spaces, brass dot matches. Closed.
- **04:** the strip now shows the typed number in full (`0041928821`, one line). The identity row's "Access Bank · 0041928821" wraps to two lines only because the chip "Not your name" is wider than "Matched": follows from the data, D.
- **10:** the picture tag prints the area once. Closed.
- **17:** chip line height fixed for the tabs (see 17 below for what is left).
- **18 arch icon:** row icon is the arch outline as in the mock. Closed. Row pitch: mock fill-run starts 301 and 374 (pitch 73); app 229, 303, 377, 451 (pitch 74); heights 55 to 56 in both. Same as round 2, 1 px rounding.
- **20 rows:** "Your details" is gone from Settings. Remaining extra row is "Your letting agent" (C, R23.9 by analogy). Toggles, chips, sign-out match.
- **Lagos caution ban (06):** row reads "Caution + inspection (₦215,000) Banned in Lagos", "Over 10% Lagos law" on agency, "Saves you ₦340,000". Matches the mock.
- **06 total:** app ₦3,000,000, mock ₦2,750,000. Class C as briefed: the mock omits the ₦250,000 legal fee.
- **11 mm:ss countdown:** with the seeded account the header still says "Pending", because the server returns `expires_at: null` for every account issued before the migration (D). With a fresh account (`MG-KD-61ABDD`, issued 22:45:51 UTC, `expires_at` +30 min) the header reads `29:08` right after load (`app-11f.png`). Behaviour works. Expiry at zero (fresh-account notice) not run: it needs a 30 min wait.
- **16 allocated state: captured.** Typing 1200000 into the refund field turns the strip green ("₦0.00 left to allocate"), and the button becomes brown "Settle & refund ₦1,200,000" (`app-16.png`). Both match the mock's allocated state apart from the amount (B, ₦1,200,000 vs ₦1,320,000: remaining excludes the agency fee, per `dispute-backend.md`).
- **06 textarea wrap: still open (A).** Mock text left edge 47 px (13 px padding), app 50 px (18 px in the sbs, left 455 minus card 405); mock wraps after "agency 15%", app after "agency". The mock textarea is white with `font-size:14px`; the app box fill is cream, not white.
- **12 strip wrap: still open (A).** The detail line still wraps ("…test keys and" / "release."); the mock fits it on one line.

## Per screen

### 01 Sign up
- C Extra "Password" field (`RegisterRequest` requires it, min 8).
- Matches: header, pills, labels, inputs, 50 px button, secondary button, label weight.

### 02 Sign in
- C Biometric strip says "Not available in this build yet" (`pubspec.yaml` has no `local_auth`).
- D Password dot count, phone digits.

### 03 Verify number
- D Phone and code digits.
- D Registered member is random.
- Matches: header subtitle format, wells, strip, Auto-fill, brass dot.

### 04 Payout bank
- C Six bank pills (`SandboxBankIdentity`), extra NIN field (`BankVerificationRequest`).
- D Resolved name "Chinedu Eze / Not your name", identity row wrap, page sits higher.

### 05 Verify flat
- A Extra pills "Use a utility bill instead" and "Use a live video instead". No checked rule found (as round 2).
- C Four discos (`SandboxMeterVerifier`).
- D Holder and address text, strip wraps to two lines.

### 06 Check quote
- A Textarea padding, fill and wrap (above).
- C Total ₦3,000,000 vs ₦2,750,000.
- Matches: chips, rows, savings line, caption position.

### 07 New letting
- C Second card (landlord phone, city, street, tenant phone, dates).

### 08 Invite (guest)
- A Label "Annual rent ₦1,200,000" vs "Annual rent + 10% fee ₦1,320,000".
- A Extra "Copy WhatsApp message" and "Copy link".
- B Headline "Agent Bala verified this house" vs landlord name; meter shown as `••••5889`.
- D Tag "…Barnawa GRA, Kaduna".

### 09 Landlord lock
- B Payout number `•••• •••• •••• 8821` vs `0041 •••• •••• 8821` (`/me` returns the last four).
- D Name "Landlord Musa".

### 10 Tenant pay and hold
- C "In plain words" row (MG-R9.3c).
- D Landlord name, tag case "2-bed flat".

### 11 NIP transfer
- C Second strip "Sandbox: no real money moves" (`product.md`).
- D Bank, number, name, "Pending" on the seeded account (see above).

### 12 Keys ready
- A Strip detail wraps to two lines.
- D Tenant name, flat text.

### 13 Test the keys
- D Code digits. Nothing else differs.

### 14 Enter code
- A Extra "Release code / Reject code" pills (no checked rule).
- C "Ask the tenant for a code" vs "Tap 4829 or 7314" (`boundary.md`).

### 15 Report problem
- B Evidence row "No evidence attached / Add photo": upload is a placeholder.
- D Amount ₦1,650,000.
- Matches: reasons, button label with naira, caption.

### 16 Resolve dispute
- A The amounts in the rows look lighter than the mock's bold mono (₦1,200,000 and ₦0 vs ₦1,320,000 and ₦0). Judged by eye on the sbs, not measured.
- B ₦1,200,000 vs ₦1,320,000.
- C Extra "Dispute summary / View" row.
- D Letting data.

### 17 Receipt
- A Strip title-to-body spacing: mock title y 674, body 695; app title 678, body 695. The card content starts 4 px lower in the app and the card top is at 545 vs 541, bottom 717 in both. Everything above the strip is shifted by the same 4 px.
- D Name, period, renewal month.

### 18 My lettings
- D Name, "3 Active", rows, totals.
- Matches: arch icons, row height and pitch, hold card, footer button, tab dot (checked on `08035555503`).

### 19 Inbox
- D Items and times. With an unread item the pill, dot and bold title match.

### 20 Settings
- C Extra "Your letting agent" row.
- D Name, bank, meter.

## Not checked

- 11 at zero (needs 30 min), sheets and modals, pressed and focus states, 1280 px layout.
- Whether the 1.2 to 1.3x button ink is renderer anti-aliasing or a heavier face (no font-file inspection).
- 16 amount weight is by eye only.
- 15 with a photo attached (the Add photo click did not attach anything).
