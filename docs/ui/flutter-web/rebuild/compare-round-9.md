# Compare round 9: desktop frames, 20 phones light and dark, fix-10 click-through, honesty and network

Independent reviewer. App under test: `public/app` built 03:15 on 2026-12-01, served on http://127.0.0.1:8210/app/ (DB `wk_dev_mai_gida`), repo HEAD 43ae2ac on `build`. No app code changed, nothing pushed, no rebuild, no stash. Only this report is committed. Scripts and pictures are in `compare-r10/` (PNGs stay untracked). Free disk stayed at 10 GB (stop line 5 GB).

## A items (block submission or break a core path)

**None found.** Every core path I drove worked on screen: carrier photo then keys confirmed, tenant Keys received, dispute opened, dispute thread with PDF, resolver flag, new letting with the 1825-day limit. What I did not run is listed at the end.

## B items (visible polish)

| # | Finding | Where / repro |
|---|---|---|
| B1 | **Inbox and one timeline row show UTC as if it were Lagos time (1 hour early).** Inbox rows for notices created at about 04:31 WAT read "03:31". The timeline row "Keys confirmed with a photo" reads "Tue 1 Dec, 3:31 am" and sits **before** "Landlord marked the flat ready 4:30 am" although the carrier acted after the landlord. Other rows (tenant confirmed 4:32, thread message 04:41) are right. | Carrier 08030000003 sends keys on a dispatched letting; tenant 08030000001 opens Inbox at 390, and My lettings > that letting at 1440 > Timeline (`pane-tenant-e6e716-c.png`, `f-tenant-inbox-light.png`). |
| B2 | **Date entry gives no format hint.** The picker's pencil field accepts day/month/year only. Typing `12/15/2032` shows "Invalid format." with no example; `15/12/2032` shows "Out of range." (limit works, seen). A Nigerian user typing month-first gets a dead end. | Agent 08030000003, 1440, New letting, Tenancy starts, pencil icon (`d10-far-typed.png`, `d10-far-after.png`). |
| B3 | **Dispute thread screen is off-brand.** Plain title "Dispute messages" with no brown header band, system font, Material icons for attach and send, while every other phone screen has the MaiGida header. | `#/lettings/MG-KD-7A7B95/dispute/messages` at 390 (`f-thread-small-sent-light.png`). |
| B4 | **Carrier screen after "The keys are at the flat" is a ~300 px blank area** above the code wells, with no confirmation sentence ("Keys confirmed, ask the tenant for the code"). | Carrier keypad on a dispatched letting after tapping the button (`f-carrier-sent-light.png`). |
| B5 | **Old waybill words in inbox copy:** "Your delivery for deal MG-KD-E6E716 has arrived", "Deal MG-KD-B0E007 was not delivered in time and is now with the resolver". This is a flat-keys product, not a parcel. | Tenant Inbox at 390 (`f-tenant-inbox-light.png`). |
| B6 | **A dispatched letting silently moves to the resolver when its transit window ends** ("Transit expired" in the timeline, inbox "A deadline passed"). While it was still open, the carrier screen offered "The keys are at the flat", and the tap returned the generic "That step is not available at this point of the letting. Refresh the screen and try again." The same happened to the tenant on arrived letting MG-KD-FE6D94 (pickup ended 29 Nov): "Could not open the dispute... not available", and the letting was already disputed. Rule is by design; the wording does not say why. | Carrier on MG-KD-B0E007 at 390; tenant on MG-KD-FE6D94 dispute screen. |
| B7 | **Rate limit shows as "Too Many Attempts." on Sign in with no wait time.** Cause: the `api` limiter is 120 per minute per IP for signed-out calls (login, /states). Two of my capture scripts on one IP triggered it and 429 also appeared in the console. A shared mobile IP could hit it. Server and app work as written; the message is bare. | Two parallel scripts sign in repeatedly from 127.0.0.1; header `X-RateLimit-Limit: 120` seen. |
| B8 | **Desktop structure differs from the mock frames by design.** The mocks show a left rail; the app shows a top bar plus a bottom dock at 1440, 1024 and 768 (accepted in rounds 7 and 8). New letting at 1440 is still a phone-style single column with a "Rule check" side card (mock: two-column form with "Deed preview"). The resolver console shows a list and "Pick a case" and needs a click to reach allocation (mock opens a case). | `pair-*-1440-light.png`, `pair-new-letting-1440-light.png`, `pair-resolver-1440-light.png`. |

## C items (later)

- C1: Landing at 1440 after sign-in is now `#/today` (round 8 N7 fixed, seen).
- C2: Dev data shows ugly titles ("R6 P", "R4 journey 2-bed", bare refs like MG-KD-D8F34D for untitled lettings); pickup shows "22273 days 19 h left" (year 2087) and "held for about 852 months" on old dev rows made before the 1825-day rule. Data, not app.
- C3: The "Draft ready ... Send it to the landlord to lock." strip still says "send" after Send was done (the button then reads "Go to My Lettings").
- C4: Phone screens show "Sandbox"/"simulated" only in Inbox, Settings and some cards. The desktop top bar carries a "Sandbox · simulated" pill (at 768 only "Sandbox").
- C5: Message typed straight after a click in the thread lost its first letter ("eviewer test message"). I typed with no wait after the click, so this may be my script; not verified.
- C6: The dock covers the bottom of lists and the Send button strip at 1440 (known).

## Task 1: desktop at 1440, 1024, 768 against the web mock frames

Captured as agent (08030000003), tenant (08030000001) and resolver (08030000005): Today, My lettings, letting detail, Explore, New letting, Inbox, Settings, Check quote, tenant pay, resolver. Light at 1440, 1024, 768; dark at 1440. Mock frames come from `web-mocks/*.png` (rendered from `docs/ui/mocks/mai-gida-web.html`); pairs are mock left, app right: `compare-r10/pair-<screen>-<width>-<theme>.png`. Viewed by eye: 1440 lettings, new letting, tenant pay, resolver; 1024 lettings; 768 lettings and 768 letting detail. The other pairs were captured but not looked at one by one (listed below). No horizontal overflow seen; nothing cut off at 768 (single column with the dock). Findings are B8, C2 and C6. Grade by frame: Lettings A/B-style layout match with rail swapped for dock (B), New letting B, Tenant pay B (data), Resolver B, Today not paired (the mock file name has a `-light` suffix my script missed).

## Task 2: 20 phones at 390, light and dark

Run twice: the first run was spoiled by Too Many Attempts (B7, 429s), so the table is from the second run (one sign-in per login, `phones2.mjs`) plus a re-run of screen 16. Pixel share against the mock over a 24/255 channel threshold (round 8 values in brackets):

| Screen | Light | Dark | Grade | Note |
|---|---|---|---|---|
| 01 Sign up | 9.2 | 10.0 | A (1:1) | same as round 8 |
| 02 Sign in | 6.2 | 6.3 | A | |
| 03 Verify number | 4.2 | 5.5 | A | |
| 04 Payout bank | 8.2 | 8.9 | A | |
| 05 Verify flat | 12.6 | 13.6 | A | |
| 06 Check quote | 18.2 | 15.7 | A | |
| 07 New letting | 16.0 | 18.4 | A | |
| 08 Invite | 20.9 | 19.4 | A | |
| 09 Landlord lock | 5.1 | 6.8 | A | |
| 10 Tenant pay | 27.4 | 27.5 | A | photo and copy differ (data) |
| 11 NIP transfer | 41.4 [35.8] | 34.2 | B | live state is "Transfer Rent / pay from any bank", mock shows the part-payment state |
| 12 Keys ready | 7.1 | 8.1 | A | |
| 13 Test the keys | 26.5 [9.7] | 34.0 | B | now carries the pickup window and the new arrival question, which the mock does not have (expected) |
| 14 Enter code | 5.5 | 5.7 | A | |
| 15 Report problem | 9.7 | 10.6 | A | |
| 16 Resolve | 22.0 | 17.2 | B | data differs, plus the new "Tenant had not confirmed the keys" card |
| 17 Receipt | 4.2 | 7.4 | A | |
| 18 My lettings | 14.8 [16.0] | 20.2 | B | list rows are real data, many untitled |
| 19 Inbox | 8.0 | 9.1 | A | key icon on arrival rows is new |
| 20 Settings | 10.4 | 10.9 | A | |

Sheets looked at: light 09-20 and dark 09-20 (`pairs-light-390-3..5.png`, `pairs-dark-390-*.png` made from the same files; I opened light only). Dark 01-08 rest on the shares and round 8. No structural difference, no overflow (`scrollWidth` 390 on all 40).

## Task 3: click-through on :8210 (seen or not seen)

Staff logins used are the sample phones `0803000000N` with the shared local password, taken from the repo scripts and devpost-testing.md. No code, token or invite link was printed or kept. Fresh letting used: MG-KD-E6E716 (funded to dispatched via the landlord screen, then carrier, then tenant); MG-KD-7A7B95 for a dispute where the tenant had not confirmed the keys; MG-KD-4D9669 is a new draft I created.

| Item | Result |
|---|---|
| Listing photos | **Not seen in a dedicated pass.** Explore and flat detail captured at 1440 (grid cards show art); I did not open a photo gallery or swipe photos. |
| Carrier arrival photo (add, chip, send) | **Seen**, light and dark (`f-carrier-photo-added-dark.png`, `f-carrier-keys-here-dark.png`, `f-carrier-sent-light.png`). Chip "Photo · scaled_waybill-safe-360-4.jpg" with a remove X; "Your location is not sent." shown. Server then logged "Keys confirmed with a photo". |
| Carrier screen in dark | **Seen** (before send, with and without the chip). The after-send state in dark was **not seen**. |
| Tenant arrival question | **Seen** (`f-tenant-question-light.png`): "Did the keys get handed over? If not, report a problem now." with Keys received and Report a problem, plus the photo card "Photo from the person who handed over the keys ... It shows no location." Dark was **not seen** for this card. |
| Tenant Keys received | **Seen.** After the tap the question card is gone and the photo card stays (`f-tenant-after-keys-light.png`); server shows the received time. |
| Inbox arrival question | **Seen**: "Did the keys get handed over?" with a key icon and "Simulated SMS: no real message is sent." |
| 'Tenant had not confirmed the keys' on the resolver | **Seen** at 390, light and dark (`f-resolver-light.png`, `f-resolver-dark.png`), after the tenant opened a dispute on MG-KD-7A7B95 before confirming. The 1440 resolver console version was **not seen**. |
| Dispute thread, PDF under 5 MB | **Seen**: a 0.3 MB PDF sent, shown as "small.pdf · 0.3 MB" in the message (`f-thread-small-sent-light.png`). |
| PDF over 5 MB refusal | **Seen**: "over5.pdf is 5.2 MB. A PDF can be at most 5 MB." in red above the input, nothing sent (`f-thread-over5-picked-light.png`). |
| Date picker limit 1825 days | **Seen**: 15/12/2032 shows "Out of range." (`d10-far-after.png`). The exact day 1825 and day 1826 boundary were **not tried**. |
| 'The rent will be held for about N months' | **Seen**: after entering 15/12/2029 and sending, "The rent will be held for about 36 months" under "Draft ready" (`d10-sent-top.png`). Also seen on the 768 detail ("about 72 months") for an older letting. |
| 3 new timeline row labels | **Two of three seen** in the 1440 timeline (`pane-tenant-e6e716-c.png`): "Keys confirmed with a photo" (arrival evidence) and "Tenant confirmed the keys were handed over" (keys received). The third, the window auto-extended label, was **not seen** (no letting in that state). |
| Carrier screen in dark | Seen (see above). |
| Arrival video | Not offered (photo only, as fix-10 states). |

## Task 4: honesty copy

Scanned the semantic text of Today, Holds, Inbox, Settings, Explore, Check quote, Payout bank, a letting, its codes screen and a receipt (390, agent login) for: Paystack, "real money", "live payment/bank", OTP, any http link, "invite link", four-digit numbers. No hits for the first six. Four-digit hits were years, last-four digits of bank accounts (••••8821) and meter numbers, no code. The codes screen for a letting that is not the tenant's showed no digits. Inbox says "Simulated SMS: no real message is sent." Desktop top bar shows "Sandbox · simulated". No receipt PDF opened this round. See C4 for how thin the sandbox label is on phone screens.

## Task 5: console and network

- Cross-origin requests: **none** in any session (desktop 12 captures per width, phone flows, honesty scan). API paths seen: `/api/v1/auth/login`, `/me`, `/lettings`, `/lettings/:ref`, `/inbox`, `/inbox/unread`, `/listings`, `/listings/:id`, `/states`, `/banks`, plus media and dispute calls, all on 127.0.0.1:8210.
- Console: only the Chromium "GPU stall due to ReadPixels" warning; errors were the 429s from B7 and one 422 (carrier tap on an expired letting, B6). No page errors.

## What I did NOT check

- 1024 and 768 pairs for Explore, New letting, Inbox, Settings, Check quote, tenant pay and resolver (captured, not looked at); dark at 1024 and 768 (not captured).
- Dark phone sheets by eye for screens 01 to 08; dark tenant question card; carrier dark after send.
- The Today pair at 1440, 1024, 768 against the mock (name mismatch in my script).
- Listing photo gallery; arrival video; 360 px; a real device; Safari and Firefox; screen reader; keyboard tab order (round 8 items N1, N6 not re-run); the command bar typing fix.
- The window auto-extended timeline label; the exact day 1825 and 1826; resolver console flag at 1440.
- Android and iOS builds.
- Whether first-letter loss in the thread input (C5) is app or script.

## Data left behind (dev DB)

MG-KD-E6E716 (now arrived and confirmed), MG-KD-7A7B95 and MG-KD-FE6D94 (now disputed), MG-KD-B0E007 (auto-disputed by transit expiry), new draft MG-KD-4D9669, one thread message with a PDF on MG-KD-7A7B95. `compare-r10/` has about 150 untracked PNGs and scripts (`flow.mjs`, `dispute.mjs`, `desk.mjs`, `phones2.mjs`, `date10b.mjs`, `honesty.mjs`, `survey.mjs`, `one.mjs`).
