# Compare round 2: MaiGida Flutter app vs the 20 phones in `docs/ui/mocks/mai-gida.html`

Independent review. No app code changed. The reviewer wrote none of the screens.

## Method

- App: `mai-gida/public/app`, rebuilt from clean HEAD `40f6566` (`flutter build web --base-href /app/`, build output 22:10, old build in `~/.Trash`). Served by the dev server on :8210 at http://127.0.0.1:8210/app/. `git status` shows no tracked Flutter file modified.
- Capture: Playwright chromium, 390x812, DPR 1, reduced motion, `document.fonts.ready` awaited, pointer parked at (2,2). Mock rendered from a copy of `mai-gida.html` with `/fonts` linked, mock chrome, bezel, shadow and radius hidden. Every app state was driven through the app as the member named per screen, route changed in-app after sign-in. No table written directly.
- Pictures (untracked and gitignored; 13 and 14 show real codes, never commit): `docs/ui/flutter-web/rebuild/compare-2/{mock,app,sbs}-NN.png` (`sbs` = mock | app | diff). Scripts: `capture.mjs`, `capture-extra.mjs`, `capture-extra2.mjs`, `measure.mjs`, `ink.mjs`, `crop.mjs` in the same folder. Extra app states: `app-19u.png` (tenant `08030000001`, 1 unread), `app-18t.png`, `app-20t.png`.
- Side effect: screen 03 registers a random `08035xxxxxx` member through the API, as in round 1.
- The diff share (`compare-2/diff.json`, 4% to 27%) is not used for judging. Judgement is by eye on every pair, plus the pixel measurements named below.
- Classes: A fixable in Flutter, B needs backend data, C deliberate and justified by a cited rule, D seed data or state only, E open owner decision (Lagos caution rule; screen 11 transfer expiry).
- Citations: I reused round 1 / fix docs only after checking them against code or spec. Checked and confirmed: `RegisterRequest` requires `password` (min 8); `BankVerificationRequest` requires `nin` (11 digits); `SandboxBankIdentity` (six banks) and `SandboxMeterVerifier` (KAEDCO/AEDC/IKEDC/EKEDC); `CreateListingRequest` requires `city` and `CreateLettingRequest` requires `tenancy_start_date`/`tenancy_end_date`; mai-gida requirements 2.4 (Lagos rule pack) and MG-R9.3c (deed highlights, En/Ha/Pcm toggle); `.kiro/steering/product.md` honesty rules (sandbox, simulated SMS); `.kiro/steering/boundary.md` (codes never shown); warden-kobo R23.9 (standing carrier relationship); `pubspec.yaml` has no `local_auth`. **Not found, so the old citation is not used:** "R7.4 never return a full NUBAN" (mai-gida requirements only mask the payout account on the receipt, 7.5) and "MG-R4.2 three verification paths" (no such line found). Differences that relied on those are class A here.

## Result

Two of the 20 screens are 1:1 (13, 19). The other 18 each have at least one class A difference.

| Screen | 1:1 | A | B | C | D | E |
|---|---|---|---|---|---|---|
| 01 Sign up | no | 1 | 0 | 1 | 0 | 0 |
| 02 Sign in | no | 1 | 0 | 1 | 1 | 0 |
| 03 Verify number | no | 3 | 0 | 0 | 2 | 0 |
| 04 Payout bank | no | 3 | 0 | 2 | 2 | 0 |
| 05 Verify flat | no | 3 | 0 | 1 | 1 | 0 |
| 06 Check quote | no | 3 | 0 | 0 | 0 | 2 |
| 07 New letting | no | 1 | 0 | 1 | 0 | 0 |
| 08 Invite (guest) | no | 3 | 2 | 0 | 1 | 0 |
| 09 Landlord lock | no | 1 | 1 | 0 | 1 | 0 |
| 10 Tenant pay and hold | no | 2 | 0 | 1 | 1 | 0 |
| 11 NIP transfer | no | 2 | 0 | 1 | 2 | 1 |
| 12 Keys ready | no | 2 | 0 | 0 | 2 | 0 |
| 13 Test the keys | **yes** | 0 | 0 | 0 | 1 | 0 |
| 14 Enter code | no | 1 | 0 | 1 | 0 | 0 |
| 15 Report problem | no | 2 | 1 | 0 | 1 | 0 |
| 16 Resolve dispute | no (state not reached) | 0 | 1 | 1 | 2 | 0 |
| 17 Receipt | no | 2 | 0 | 0 | 3 | 0 |
| 18 My lettings | no | 2 | 0 | 0 | 4 | 0 |
| 19 Inbox | **yes** | 0 | 0 | 0 | 3 | 0 |
| 20 Settings | no | 2 | 0 | 1 | 3 | 0 |

## Round 1 claims re-checked

Fixed since round 1 (measured): primary button is now 50 px tall on every screen, as the mock's `.cta` (scan at x=40: top/bottom 692 to 741, 744 to 793, 681 to 730 in both). Its red drop shadow is present. Secondary buttons now match the mock height. Header icons match by eye on all screens except the 18 row icons. Input fill and field gap on 01 match (label pitch 77 in both). Header title sizes match. The 05 meter lookup now returns holder, address and count (round 1's B is gone). The 08 location tag now appears.

Still open from round 1, now in the lists: Lagos caution rule (06), `local_auth` copy (02, C), password and NIN fields (C).

## Shared difference

- **S1 (A) Primary button label is lighter than the mock.** The mock `.cta` is `font-weight:700`. Light pixels inside the button, mock vs app: 01 546/382, 02 432/303, 05 484/327, 06 626/447, 09 501/365, 10 556/385, 11 520/329, 12 663/474, 17 702/501, 18 615/436. The app carries about 70% of the mock's ink on every one, so the face renders as a medium weight, not 700. `app_theme.dart` asks for `FontWeight.w700` (lines 79 and 99), so the 700 request does not reach the glyphs for the Hanken Grotesk button style. Counted once in each row that has a brown or red primary button (01 to 12, 15, 17, 18; 16's button is disabled, 13 and 14 have no primary button).
- **S2 (A) The ₦ sign in two button labels renders as an empty box.** "I have sent □1,320,000" on 11 and "Freeze □1,650,000 & open dispute" on 15 (3x crop in `compare-2/crop-btn.png`, mock top, app below). The mock draws the naira sign. Everywhere else in text the sign renders, so it is the button label style that misses the fallback glyph. Counted on 11 and 15.
- **S3 (A) The Inbox tab dot is missing in the app.** The mock shows a brown dot on the Inbox tab on 18 and 20. The tenant `08030000001` has 1 unread (19u shows "1 Unread") and `app-18t.png` and `app-20t.png` show no dot on the tab. Not proven: the inbox may mark items read on open, and 18t/20t were captured after 19u. Counted on 18 and 20 as A, to be confirmed.
- **S4 (A) Dock caption sits 1 px lower** on 05 and 06 (button top 720 vs 719). Not counted on its own; listed under 05 and 06.

## Row pitch on 18

Both earlier numbers are right and measure different things. `compare-round-1.md` "mock 61.4 px" is the height of one row card (about 61 px, 2 px border included). `fix-2-core.md` "73.5 px" is the top-to-top pitch (61.4 plus a 12 px gap). Measured now on the pictures, by scanning x=24 for the card fill: mock fill-run starts 301 and 374 (pitch 73); app fill-run starts 229, 303, 377, 451 (pitch 74, 74, 74) with the same 56 px fill height as the mock (55 to 56). So pitch is 73.5 within 1 px in both, and row height matches. The mock has only three rows and one more interval is not available, so the 1 px is rounding, not a difference. Row icons are a separate difference (18 below).

## Per screen

### 01 Sign up (no session, mock name and phone typed)
- A S1 button label weight.
- C Extra "Password" field: `RegisterRequest` requires it (min 8). The card is taller by one field as a result and the whole card sits 77 px higher.
- Matches: header, pill row, card title, field gap, white inputs, 50 px button, 44 px secondary.

### 02 Sign in
- A S1.
- C Biometric strip: mock "Face ID / Biometric unlock ready" with a green dot, app "Not available in this build yet. Sign in with your password." with a brass dot. `pubspec.yaml` has no `local_auth`, so claiming ready would be false.
- D Password length (10 vs 15 dots).

### 03 Verify number (member just registered through the app)
- A S1.
- A Header subtitle shows the phone as `8035634515` (no leading 0, no spaces); mock `0803 442 1908`.
- A Strip dot is lighter than the mock's brass `#b47b09` (already noted in `fix-2-core.md`, still open).
- D Phone digits and code digits.
- Matches: six wells, strip title bold, Auto-fill button height, Step 2 pill.

### 04 Payout bank (landlord `08030000002`, NUBAN `0041928821` typed)
- A S1.
- A Strip shows `Access Bank · ••••••8821`; mock shows the typed number in full. No checked rule requires masking a number the user just typed.
- A That strip wraps to two lines; the mock keeps one line.
- C Six bank pills in two rows vs four: `SandboxBankIdentity` lists six.
- C Extra "11-digit NIN" field: `BankVerificationRequest` requires `nin`.
- D Resolved name "Chinedu Eze / CE / Not your name" vs "Alhaji Musa Bello / MB / Matched" (sandbox resolver).
- D The page sits higher because of the extra pill row and NIN field (follows from the two C items).

### 05 Verify flat (landlord `08030000002`, meter typed)
- A S1.
- A S4 dock caption 1 px lower.
- A Extra "Use a utility bill instead" and "Use a live video instead" pills: no checked rule found for them (MG-R4.2 text not located).
- C Four discos (KAEDCO, AEDC, IKEDC, EKEDC) vs three: `SandboxMeterVerifier` has four fixtures.
- D Result strip holder and address ("Aisha Bello", "12 Barnawa GRA, Kaduna", "2 active lettings") vs mock's.
- Matches: meter field in mono, white input, strip layout.

### 06 Check quote (agent `08030000003`, mock text pasted)
- A S1, A S4.
- A Quote textarea: app text is larger and the box padding wider, so the text wraps after "agency" where the mock wraps after "agency 15%".
- E Row "Caution + inspection (₦215,000) Banned in Lagos" vs app "Inspection (₦15,000) Banned in Lagos": the server does not refuse caution. Requirement 2.4 names agency, legal and inspection only.
- E Total ₦2,750,000 vs ₦3,200,000 and "Saves you ₦340,000" vs ₦390,000: follows from the caution decision.
- Matches: chips (Over 10% Lagos law, Banned in Lagos), agency row amount, caption.

### 07 New letting (agent `08030000003`, 1200000 typed, Kaduna)
- A S1.
- C Second card (landlord phone, city, street, tenant phone, tenancy start) makes the screen scroll and top-aligned: `CreateListingRequest` requires `city`, `CreateLettingRequest` requires the tenancy dates.
- Matches: state pills, rent, fee ₦120,000, 10/15/+Caution chips, rule strip, dock caption.

### 08 Shareable invite (reached through 06, real import)
- A S1.
- A Label "Annual rent ₦1,200,000" vs mock "Annual rent + 10% fee ₦1,320,000". No checked rule found.
- A Extra "Copy WhatsApp message" and "Copy link" under the caption. No checked rule found.
- B Headline "Agent Bala verified this house" vs "Alhaji Musa Bello verified this house": no API field names the verifying landlord.
- B Strip "Meter ••••5889 verified" vs the full meter number: the invite carries no meter number.
- D Tag "2-Bed Flat · Barnawa GRA, Kaduna" vs "…Barnawa GRA" (now present; text is the import's).

### 09 Landlord lock (landlord `08030000002`, MG-KD-1EF81A)
- A S1.
- B Payout number `•••• •••• •••• 8821` vs `0041 •••• •••• 8821`: `/me` returns only the last four.
- D Name "Landlord Musa" vs "Alhaji Musa Bello".
- Matches: lock icon, rent card, Agent 10% pill, decline button.

### 10 Tenant pay and hold (tenant `08030000001`, MG-KD-757AA3)
- A S1.
- A Picture tag reads "2-bed flat, Barnawa GRA · Barnawa GRA": the title and the area are both printed. The mock tag has the area once.
- C Extra "In plain words" row (MG-R9.3c deed highlights with En/Ha/Pcm toggle).
- D Landlord row name "Landlord Musa" vs "Alhaji Musa Bello".
- Matches: picture, "Held safely until keys fit", split toggle, bar, ₦1,320,000.

### 11 NIP transfer (tenant `08030000001`, MG-KD-757AA3)
- A S1.
- A S2 empty box instead of ₦ in "I have sent □1,320,000".
- E Header pill "Pending" vs "29:45" (transfer expiry is an open owner decision).
- C Second strip "Sandbox: no real money moves. Live custody runs through a CBN-licensed bank or trustee partner account, never MaiGida itself." `product.md` honesty rules require it.
- D Bank "WEMA BANK" and number `9000 110 997`, name "MAIGIDA HOLDS FBO" vs "PROVIDUS BANK", `9910 283 741`, "MaiGida Escrow / Barnawa" (sandbox account).
- D The first strip text is the same; the app's second strip pushes the card up by one strip height.

### 12 Keys ready (landlord `08030000002`, MG-KD-8E9AC4)
- A S1.
- A The strip detail wraps to a second line ("…test keys and release." then "release."): mock fits on one line, so the app body text is wider or the padding larger.
- D Tenant "Tenant Amina" vs "Hajiya Amina Sani", flat "2-bed flat, Barnawa GRA" vs "2-Bed, Barnawa GRA".
- Matches: key icon, title wrap, strip.

### 13 Test the keys (tenant `08030000001`, MG-KD-FE6D94)
- D Code digits (4886 / 0510 vs 4829 / 7314).
- No other difference: check tiles (green, green, empty), Release and Reject tiles, ink of the digits, "Report a problem instead".

### 14 Enter code (agent `08030000003`, MG-KD-FE6D94)
- A Extra "Release code / Reject code" pills above the strip. No checked rule found (the handover lists agent entry of the reject code as open).
- C Strip "Ask the tenant for a code" vs mock "Tap 4829 or 7314": the mock would show the codes to the agent; `boundary.md` says codes never appear in the client.
- Matches: four wells, keypad, CLR/DEL, header.

### 15 Report problem (tenant `08030000001`, MG-FC-BBFAE8)
- A S1 (button label weight).
- A S2 empty box instead of ₦ in "Freeze □1,650,000 & open dispute".
- B Evidence row "No evidence attached / Add photo" vs "Evidence photo attached door_lock_barnawa.jpg / Ready": the upload is a placeholder (`dispute-backend.md`, `shortcut:` in `open_dispute_screen.dart`).
- D Amount ₦1,650,000 vs ₦1,320,000.
- Matches: three reason rows, first ticked, caption.

### 16 Resolve dispute (resolver `08030000005`, MG-KD-00D063)
- B Frozen ₦1,200,000 and "₦1,200,000.00 left to allocate" vs ₦1,320,000: the screen uses the hold's remaining amount, which excludes the agency fee (`dispute-backend.md`, not recomputed by me).
- C Extra "Dispute summary / View" row at the top of the card (`dispute-backend.md`).
- D State: amounts not entered, so the strip is brass and the button is the disabled grey "Settle this split"; the mock shows the allocated state with a brown "Settle & refund ₦1,320,000".
- D Refund row ₦0 vs ₦1,320,000 (same cause).
- Not rated 1:1 because the allocated state was not captured; a difference in the enabled button or green strip could be hidden.

### 17 Receipt (tenant `08030000001`, MG-KD-C1D416)
- A S1.
- A The card is 4 px shorter than the mock (545 to 717 vs 541 to 717): rows sit about 4 px lower from the amount down, so internal spacing differs.
- D "Paid to Landlord Ngozi" vs "Alhaji Musa Bello", period "Jan 2033-Dec 2033" vs "Dec 2026-Nov 2027", "Nov 2033" vs "Oct 2027".
- Matches: header, tabs, amount, stamp, strip, 700 mono on agent fee (visibly bold), CTA (S1 applies).

### 18 My lettings (landlord `08030000004`)
- A Row icons: mock draws a plain arch outline, the app draws a house with a roof.
- A S3 Inbox tab dot missing (to confirm).
- D Name, "3 Active" vs "2 Active", rows, statuses, amounts, protected total.
- Row pitch and height: see "Row pitch on 18". Hold card, CTA and tab bar match.

### 19 Inbox (landlord `08030000004`, and tenant `08030000001` for the unread state)
- D Items, times, the "2 Unread" pill and unread dots (mock has two unread; landlord has none). Checked with the tenant: "1 Unread" pill, brown dot, bold title all render as in the mock.
- Matches: card list, dividers, "Mark all alerts read" button, tab highlight.

### 20 Settings (landlord `08030000004`, tenant for comparison)
- A Extra row "Your details" (profile edit): `screens-18-20.md` itself says no requirement puts it on this screen.
- A S3 Inbox tab dot missing (to confirm).
- C Extra row "Your letting agent": warden-kobo R23.9 (standing agent/carrier relationship); the mapping from "carrier" to "letting agent" is by analogy.
- D Name, bank ("Zenith · ••••5678" vs "Access · ••••8821"), meter.
- Matches: toggles (green, same size), locked/bound chips, sign-out button.

## Not checked

- Screen 16 allocated state and every sheet or modal; screens 03 after a real code entry; pressed and focus states; 1280 px web layout.
- The Inbox tab dot (S3) after opening the inbox once.
- Whether `FontWeight.w700` reaches the Hanken Grotesk glyphs (S1): measured by ink only, not by inspecting which font file loaded.
- Not in scope, seen in a doc I read: `dispute-backend.md` reports `storage/logs/laravel.log` holds a password prefix in old stack traces.
