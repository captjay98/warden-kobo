# Compare round 1: MaiGida Flutter app vs the 20 phones in `docs/ui/mocks/mai-gida.html`

Independent review. No app code changed. Reviewer wrote none of the screens.

## Method

- App: HEAD `d74460d` built in a detached worktree (`.worktrees/compare-1`) with `flutter build web --base-href /app-g/`, served from `mai-gida/public/app-g` at http://127.0.0.1:8210/app-g/. The dev server on :8210 was down when I got to it and I restarted it with the command in the brief (`CACHE_STORE=file ... --no-reload`). The main checkout's uncommitted edits (screens 15, 16, dispute backend) are not in this build, but the server runs the main checkout's PHP.
- Capture: Playwright (chromium headless shell), 390x812, DPR 1, reduced motion, `document.fonts.ready` awaited, pointer parked at (2,2). The mock was rendered from a copy of the HTML with the `fonts/` folder linked in (`mai-gida/public/fonts`), because `docs/ui/mocks/` has no `fonts/` folder of its own. Mock chrome (workbench bar, bezel, shadow, radius) hidden so only the 390x812 screen is compared.
- Each app state was driven through the app (sign-in, typing, taps) as the member named below. Token is in memory, so each screen was reached by changing the in-app route after sign-in. No tables written directly. Side effects through the API: a new member `08035550101` (screen 03 sign-up), a login token per member, and screen 08's CTA created an imported listing/invite as agent `08030000003`.
- Output (untracked, never commit; 13 and 14 show real codes): `docs/ui/flutter-web/rebuild/compare-1/{mock,app,sbs}-NN.png`. `sbs` is mock | app | diff (red = pixel delta over 24/255). The "diff" column below is the share of pixels over that threshold. It is large everywhere because the app's dock is 8 px shorter, which shifts every bottom-aligned block (see S1); read the lists, not the number.
- Mock bezel (rounded black frame) is a device frame in the mock, not UI. It is not counted.
- Classes: A fixable in Flutter now, B needs backend data, C deliberate and justified by a spec or steering rule (cited), D seed data only.

## Result

No screen is 1:1. Every screen with a dock has at least the shared button difference S1 (class A), measured on all of them.

| Screen | 1:1 | A | B | C | D | diff px |
|---|---|---|---|---|---|---|
| 01 Sign up | no | 5 | 0 | 1 | 0 | 12.2% |
| 02 Sign in | no | 4 | 0 | 1 | 1 | 9.2% |
| 03 Verify number | no | 4 | 0 | 0 | 2 | 7.7% |
| 04 Payout bank | no | 4 | 0 | 3 | 1 | 9.8% |
| 05 Verify flat | no | 3 | 1 | 2 | 0 | 10.0% |
| 06 Check quote | no | 3 | 2 | 0 | 0 | 9.6% |
| 07 New letting | no | 2 | 0 | 2 | 0 | 16.8% |
| 08 Invite (guest) | no | 2 | 3 | 2 | 0 | 14.4% |
| 09 Landlord lock | no | 2 | 1 | 0 | 1 | 14.1% |
| 10 Tenant pay and hold | no | 2 | 1 | 1 | 1 | 23.1% |
| 11 NIP transfer | no | 3 | 1 | 1 | 2 | 20.6% |
| 12 Keys ready | no | 2 | 0 | 0 | 2 | 6.9% |
| 13 Test the keys | no | 4 | 0 | 0 | 1 | 8.1% |
| 14 Enter code | no | 1 | 0 | 2 | 0 | 6.2% |
| 15 Report problem | no | 2 | 0 | 1 | 1 | 9.7% |
| 16 Resolve dispute | no | 3 | 0 | 0 | 0 | 6.9% |
| 17 Receipt | no | 2 | 0 | 0 | 3 | 9.8% |
| 18 My lettings | no | 4 | 0 | 0 | 3 | 6.7% |
| 19 Inbox | no | 2 | 1 | 0 | 2 | 4.9% |
| 20 Settings | no | 4 | 0 | 1 | 2 | 5.9% |

Screens closest to 1:1 once S1 to S4 are fixed: 14, 16, 12, 13, 15, 17, 18, 19, 20. Furthest: 10, 11, 07, 08.

## Shared differences (measured on every screen; counted once in each row above)

- **S1 (A) Primary button is 42 px, the mock's `.cta` is 50 px.** Measured by scanning the red run at x=30: mock 693-742 (50 px), app 708-749 (42 px) on 01, 02, 09; mock 745-794 vs app 752-793 on 10, 11, 12, 17; same 50 vs 42 on 06, 07, 18. The mock button also carries a visible red drop shadow (`0 6px 16px rgba(141,51,20,.24)`); the app's is much weaker (the diff image glows under every mock button). Label is 15 px in the mock, about 14 px in the app. The shorter dock is why bottom-aligned content sits 8 to 16 px lower on every screen. This contradicts `shared-pieces.md` row 4 ("Primary: 50 px"): the built button is 42.
- **S2 (A) Secondary button (`.btn-soft`) is about 36 px, mock is 44 px.** 01, 02, 13, 19 (the "I already have an account", "Reset password", "Report a problem instead", "Mark all alerts read" buttons).
- **S3 (A) Header icons are Material icons, the mock draws its own thin-outline glyphs.** Differs on 01, 02, 04, 06, 07, 09 (lock has a keyhole in the app), 11, 12, 13, 16, 18, 20. Close enough to match by eye on 03, 05, 14, 15, 17, 19.
- **S4 (A) Header title sits about 2 px higher and 2 to 3% wider than the mock** (title ink starts y 24 vs 26; for example "My Lettings" 118 px vs 115 px wide, "Verify Number" 150 vs 147). Header height, peaks, colour and pill match.
- **S5 (A) Text inputs have a cream fill in the app, white in the mock** (01, 02, 04, 05, 07). Field gap is 12 px in the app and 10 px in the mock (01: label-to-label pitch 80 vs 77).
- Not differences: red header band, peaks, lattice, plaster dot ground, card radius, chip shapes, the 4-tab bar structure, 390 px column.

Previous reports corrected by this review: `screens-06-08.md` says the 06 chips read "Over the cap" and "Refused here" and the 04/05 result strips only appear after save. Today the 06 chips read "Over 10% Lagos law" and "Banned in Lagos" as in the mock, and 04 shows the person strip as soon as the 10 digits are typed. `screens-01-05.md` still describes the old behaviour.

## Per screen

State and member used are in the heading. "mock" is the phone, "app" is the Flutter build.

### 01 Sign up (no session; fields typed with the mock's name and a phone)
- A S1 CTA 42 vs 50 px, no red shadow.
- A S2 "I already have an account" 36 vs 44 px.
- A S3 header icon: mock plain house outline, app Material home with a door.
- A S5 white vs cream inputs, 12 vs 10 px field gap.
- A Card title "Create your account" about 7% wider in the app (serif size or weight; mock 209 px, app about 225 px).
- C Extra "Password" field (app only). `POST /auth/register` requires `password` min 8 (`screens-01-05.md` 01).

### 02 Sign in (no session; mock phone and a typed password)
- A S1, S2, S3, S5 (as above).
- C Biometric strip copy and dot: mock "Face ID / Biometric unlock ready" with a green dot, app "Not available in this build yet" with a brass dot (no `local_auth`; `screens-01-05.md` 02).
- D Typed password length differs (9 dots vs 10).

### 03 Verify number (member `08035550101` registered through the app)
- A S1 CTA.
- A Card title "Enter 6-digit SMS code" wider in the app (mock about 225 px, app about 255 px).
- A Strip title "In-app SMS: ######" lighter and smaller in the app (about 600 weight, 13 px vs bold 14 px).
- A "Auto-fill" button about 36 px, mock 44 px (S2 family).
- D Phone number and code digits.
- Matches: six wells (size, radius, dots), "Step 2" pill, strip layout.

### 04 Payout bank (landlord `08030000002`, NUBAN `0041928821` typed, not saved)
- A S1 CTA; A S3 icon (mock awning/pavilion, app columns); A S5 input fill.
- A Person strip: the app wraps "Access Bank · ••••••8821" onto two lines, mock keeps one line.
- C Extra "11-digit NIN" field: `POST /verifications/bank` requires `nin` (`screens-01-05.md` 04).
- C Six bank pills (two rows) vs four in the mock: sandbox supports six (`screens-01-05.md` 04).
- C Masked number "••••••8821" vs mock's full "0041928821": R7.4, never return a full NUBAN (`screens-01-05.md` 04).
- D Strip shows "Chinedu Eze / CE / Not your name" (sandbox resolver) vs "Alhaji Musa Bello / MB / Matched".

### 05 Verify flat (landlord `08030000002`, meter `4501-8829-310` typed, not bound)
- A S1 CTA.
- A Meter field is in the body font; mock uses mono (`screens-01-05.md` 05 lists it as "not changed").
- A S5 input fill.
- B Result strip "Meter matched · Barnawa GRA, Flat 2B / Registered to ... · 0 active lettings" is absent before binding: needs a meter-lookup endpoint that returns holder, address and active count.
- C Four disco pills vs three (`screens-01-05.md` 05).
- C Extra "Use a utility bill instead" and "Use a live video instead" pills: MG-R4.2 requires three paths (`screens-01-05.md` 05).

### 06 Check quote (agent `08030000003`, mock text pasted)
- A S1 CTA; A S3 icon (mock round bubble, app rectangular).
- A "Legal MaiGida total" amount is larger in the app than the mock's 13 px bold mono.
- B Total reads ₦3,200,000 vs ₦2,750,000, saving ₦390,000 vs ₦340,000: the parser does not read "₦2.5M" or "(₦375k)" the way the mock text implies (`screens-06-08.md` 06 item 3).
- B Rows: app lists "Inspection (₦15,000)" only; mock has "Caution + inspection (₦215,000) Banned in Lagos". The server does not refuse caution (`screens-06-08.md` 06 item 3).
- The agency row amount matches. The mock text with the "₦2.5M" shorthand is not reproducible through the API.
- Matches: chip wording, strip, caption "Powered by check_rent_quote", header pill.

### 07 New letting (agent `08030000003`, 1200000 typed, Kaduna)
- A S1 CTA; A S3 icon (mock plain house, app house with buildings).
- C Second card "Landlord's phone / City / Street address / Tenant's phone / Tenancy start" (API requires them; `screens-06-08.md` 07 item 1). Because of it the page scrolls and the content is top-aligned, where the mock is one short bottom-aligned card (`screens-06-08.md` 07 item 8).
- C Fee computed in app, "+ Caution" opens an amount field (`screens-06-08.md` 07 items 2 and 3); no visible difference in this state.
- Matches: state pills, rent figure, "Your fee ₦120,000" in red, chips, rule strip copy, dock caption.

### 08 Shareable invite (reached through 06's CTA as agent `08030000003`, real import)
- A S1 CTA; A S3 link glyph differs.
- B Dark tag on the picture ("2-Bed Flat · Barnawa GRA") is missing; the import found no location (`screens-06-08.md` 08 item 1).
- B Headline "Agent Bala verified this house" vs "Alhaji Musa Bello verified this house": no API returns the verifying landlord (`screens-06-08.md` 08 item 1).
- B Strip detail "Meter ••••5889 verified" vs "Meter 4501-8829-310 verified": no meter or tenant count on an invite.
- C Label "Annual rent ₦1,200,000" vs "Annual rent + 10% fee ₦1,320,000" (`screens-06-08.md` 08 item 2).
- C "Copy WhatsApp message" and "Copy link" under the caption (`screens-06-08.md` 08 item 3).
- Note: the first attempt with the mock's exact paste text ended on "That did not work: We could not make an invite" in the Check Quote screen. The dev server was found down a few minutes later, so the cause may have been the server, not the screen. Not reproduced; the second attempt (explicit-naira text) worked.

### 09 Landlord lock (landlord `08030000002`, letting MG-KD-1EF81A)
- A S1 CTA and S2 "Decline this draft" 36 vs 44 px.
- B Payout number "•••• •••• •••• 8821" vs "0041 •••• •••• 8821": `/me` gives only the last four (`screens-09-11.md` 09 item 1).
- D Holder "Landlord Musa" vs "Alhaji Musa Bello".
- Matches: rent card, lattice, "Agent 10%" chip, dark card gradient and stamp state, header meter text.

### 10 Tenant pay and hold (tenant `08030000001`, MG-KD-1EF81A)
- A The split bar is not drawn: pale empty track (pixel (232,220,200)) with the "If keys work" state selected, even after 8 s; the mock shows a green landlord segment and a red agent segment.
- A S1 CTA.
- B Landlord strip: app "Landlord Musa / Rent goes only to their locked account", no bank and no "Verified" chip; the letting API gives no masked payout or verified flag to a tenant (`screens-09-11.md` 10 item 3).
- C Extra "In plain words" row (MG-R9.3c; `screens-09-11.md` 10 item 6).
- D Tag "2-bed flat, Barnawa GRA · Barnawa GRA" vs "2-Bed Flat · Barnawa GRA" (seed title; `screens-09-11.md` 10 item 4).

### 11 NIP transfer (tenant `08030000001`, MG-KD-757AA3)
- A S1 CTA; A S3 icon (mock pavilion, app columns).
- A Amount "₦1,320,000" vs mock "₦1,320,000.00".
- B Header pill "Pending" vs "29:45": checkout API sends no expiry (`screens-09-11.md` 11 item 7).
- C Extra "Sandbox: no real money moves" strip: `.kiro/steering/product.md` honesty rules and MG-R6.3 (`screens-09-11.md` 11 item 8).
- D Bank "WEMA BANK / 9000 110 997 / MAIGIDA HOLDS FBO" vs "PROVIDUS BANK / 9910 283 741 / MaiGida Escrow / Barnawa".
- D Account-name capitalisation comes with the sandbox data.

### 12 Keys ready (landlord `08030000002`, MG-KD-8E9AC4)
- Seed note: no funded-but-not-arrived letting is left in the dev DB, so this is an arrived letting. The screen draws the same content for it. Not captured: the "already marked ready" variant.
- A S1 CTA; A S3 icon (mock diagonal key, app horizontal key).
- D "Tenant Amina" vs "Hajiya Amina Sani"; "2-bed flat, Barnawa GRA" vs "2-Bed, Barnawa GRA" (`screens-12-17.md` item 9).
- Matches: card, lattice, kv rows, brass-dot strip copy, header.

### 13 Test the keys (tenant `08030000001`, MG-KD-FE6D94, arrived)
- A S2 "Report a problem instead" 36 vs 44 px.
- A S3 icon (mock diagonal key, app horizontal).
- A Tile labels are lighter in the app (about 500 to 600 vs 700) and the code digits are regular weight where the mock's are bold mono.
- A Dock top edge sits 8 px lower than the mock's.
- D Codes "3079 / 9322" vs "4829 / 7314" (server codes; `screens-12-17.md` item 4).
- Note: the first letting I tried (MG-KD-8E9AC4) had a dispute opened on it by another worker, so the screen showed "No code is needed now". `screens-12-17.md` item 4 says that state exists; the mock has only the arrived state.

### 14 Enter code (agent `08030000003`, MG-KD-FE6D94)
- A Strip title "Ask the tenant for a code" is 600 weight where the mock's "Tap 4829 or 7314" is bold; wells and keys look the same weight by eye (measured positions of the keypad match to 1 px).
- C Release code / Reject code toggle row (app only): the server checks a code per kind (`screens-12-17.md` item 1). It pushes the wells about 50 px up.
- C Prompt text "Ask the tenant for a code" so no code prints (`screens-12-17.md` item 2).
- Matches: header, wells, keypad geometry, CLR/DEL, fee line.

### 15 Report problem (tenant `08030000001`, MG-FC-BBFAE8; "Add photo" tapped, nothing submitted)
- A S1 CTA (danger red, same 42 vs 50).
- A Reason tiles 48 vs 50 px and a lighter label weight.
- C File name "evidence_1.jpg" vs "door_lock_barnawa.jpg": no upload, placeholder key (`screens-12-17.md` item 5).
- D Amount ₦1,650,000 vs ₦1,320,000.
- Not visible but noted: the chosen reason is not sent (no field on `POST /disputes`). Behaviour not judged per the brief.

### 16 Resolve dispute (tenant-as-party `08030000001`, MG-KD-00D063, refund typed ₦1,320,000, nothing submitted)
- A S1 CTA.
- A Amounts are typed in the body font; the mock draws them in bold mono.
- A S3 icon (mock custom balance glyph, app Material scales).
- Matches: rows, hairline, ok-green dot, "₦0.00 left to allocate", button label.
- Not judged: behaviour. `screens-12-17.md` item 6 says a staff resolver gets 404 here; not checked.

### 17 Receipt (tenant `08030000001`, MG-KD-C1D416)
- A S1 CTA.
- A "Agent fee ₦120,000" amount is regular weight, the mock's is bold mono.
- D "Landlord Ngozi" vs "Alhaji Musa Bello"; "Jan 2033-Dec 2033" vs "Dec 2026-Nov 2027"; "Nov 2033" vs "Oct 2027" (seed dates; `screens-12-17.md` item 8).
- Matches: Keys accepted / Rejected pills, stamped chip, big mono amount, Year-2 strip.

### 18 My lettings (landlord `08030000004`, 4 lettings, closest to the mock's 3)
- A S1 CTA ("+ New letting or check quote").
- A Tab labels are about 500 weight at 11 px; the mock's are bold.
- A Inbox tab dot is missing although the member has one unread notice; the mock shows it. `screens-18-20.md` item 5 says the dot shows while unread > 0.
- A S3 row house icon (mock simple outline, app Material with door).
- D "Landlord Ngozi", "4 Active", ₦5,610,000, row list and chips (the mock has three rows).
- With tenant `08030000001` (18 lettings) the pinned CTA is pushed off screen by the list; with 4 it is present.

### 19 Inbox (landlord `08030000004`)
- A S2 "Mark all alerts read" 36 vs 44 px, lighter label.
- A Notice titles are lighter in the app.
- B The mock's notice types "Landlord locked ••••8821" and "Surulere letting refunded" are not produced by the backend (`screens-18-20.md` item 4); the app shows "Dispute update" and "Verification code".
- D Times are real (20:07, 19:18) vs "14:05 / Yesterday / 21 Nov"; body text is the real SMS.
- Matches: header, unread dot, hairline card, pinned button.

### 20 Settings (landlord `08030000004`)
- A Header icon: mock crosshair circle, app gear.
- A Verified meter shows "AEDC 33012255770"; mock formats "KAEDCO 4501-8829-310" (hyphens, a client-side formatting job).
- A "Sign out of MaiGida" is a pink-filled button; mock is a cream button with a thin red border.
- A Inbox tab dot missing (same as 18).
- C Extra rows "Your details" and "Your letting agent": R23.9 standing agent relationship (`screens-18-20.md` item 1).
- D Names, bank "Zenith Bank · ••••5678", meter.

## Not checked

- Resolver behaviour on 16 (the account that can act), pressed/focus/error states, 360 px width, a device or APK, screen 12's "already marked" state and a really funded-not-arrived letting for 12.
- Font-weight and size differences marked "by eye" were not measured; heights, positions and widths quoted as numbers were.
- Mock Besley 500/600 files report "unloaded" in the browser (only 700 is used by the mock's headings), so serif weight comparisons rely on the 700 face.
