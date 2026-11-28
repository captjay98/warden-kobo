# Compare round 8: phones light and dark, desktop workspace, keyboard, journey, leak sweep

Independent reviewer. No app or server code changed, nothing pushed, no Flutter build. App is `public/app` (2e5b7ba) on :8210 (not touched). Scripts and pictures are in `compare-r9/` (only this report is committed; the png and log files stay untracked). Free disk stayed at 3.5 to 10 GB (never below the 3 GB stop).

## Deviations and unverified (read first)

1. **Budget overrun.** The 90 min budget was passed: the session was interrupted at 19:35 and resumed at 21:27. I stopped adding checks after resuming and wrote this from what had already run.
2. **Desktop frames were not paired with the 87 web mock frames.** I looked at my own captures of the app and compared them with what the build reports and the mock list describe, not with the `web-mocks/*.png` images side by side. So the desktop table below gives A/B/C/D for what I saw, **not a 1:1 verdict against a mock frame**. Pairs inspected: none for desktop. Phone pairs (mock beside app) were inspected as listed in the phone section.
3. **Not run on desktop:** DOUBLE_LETTING on the lock pane (a re-run for Ngozi's meter at 14/10/2028 ran, but its later steps only show timeouts and I did not read a lock refusal; the earlier phone result in round 7 stands), no payout bank refusal, caretaker with a fee (only the hidden fee chips were seen), the agent journey with an agency fee (the journey ran as a caretaker, see 4). Over-cap listing was run (see journey).
4. **Journey was run as caretaker Musa (08030000002) for landlord Chinedu Eze (08030000093) and tenant Amina**, because the meters of Ngozi and Musa have no free year in the 2-year date picker (round 7 N6). Letting `MG-KD-AA4EA1`, rent ₦1,200,000, fee ₦0, start 14 Jun 2028. The two bank transfers were signed webhooks sent by script (₦528,000 then ₦792,000). The release code was read from a screenshot (9250) and keyed in by tapping the pane. The first run used an API call to read the code; that call re-issued the codes (see N3), so the key was wrong and the pane showed "Code not accepted". The final release was correct.
5. **Stale dev data added:** letting `MG-KD-AA4EA1` (released), a few other `Journey Close` drafts from failed runs, one listing posted with a 20% agency fee in Kaduna (over-cap test, `Barnawa GRA` 2-bed), receipt PDF at `.tmp/receipt.pdf`.
6. **Widths:** phones at 412 and 430 were captured for all 20 screens in light and dark (no overflow). Their pixel shares are against the 390 mock and are only a drift check, not a 1:1 test. 1024 and 768 desktop: Today, My lettings, letting detail, light and dark captured; only 1024 light My lettings and 768 dark detail were looked at.
7. **Network sweep covers** the sessions in `kb.mjs` and `d2.mjs` (144 API responses). The journey sessions were not recorded, so reveal/submit responses were not swept (I know from my own API call that reveal returns `release` and `reject`, which is its purpose).
8. **Not checked:** a real device, real mobile data, screen reader, text selection by eye (see N6), the dock after scrolling back up, 360 px, Safari/Firefox.

## Phones: 20 screens at 390, light and dark

Pixel share against the mock (over a 24/255 channel difference), light then dark. Round 7 light values in brackets where they changed. Dark mock: `mai-gida-dark.html`, each screen shot from its pair (`dmock-NN.png`).

| Screen | Light | Dark | 1:1 (no A) | Note |
|---|---|---|---|---|
| 01 Sign up | 9.2 | 10.0 | yes / yes | |
| 02 Sign in | 6.2 | 6.3 | yes / yes | |
| 03 Verify number | 4.2 | 5.6 | yes / yes | |
| 04 Payout bank | 8.2 | 8.9 | yes* / yes* | Matched state not seen |
| 05 Verify flat | 12.6 | 13.6 | yes / yes | |
| 06 Check quote | 18.2 | 15.7 | yes / yes | |
| 07 New letting | 16.0 (17.7) | 18.4 | yes / yes | shows Agent chips, mock one-link case |
| 08 Invite | 20.9 | 19.4 | yes / yes | |
| 09 Landlord lock | 5.1 | 6.8 | yes / yes | |
| 10 Tenant pay | 27.4 | 27.5 | yes / yes | live data differs from mock (photo, copy) |
| 11 NIP transfer | 35.8 | 31.0 | yes / yes | state differs (part payment vs mock) |
| 12 Keys ready | 7.1 | 8.1 | yes / yes | |
| 13 Test the keys | 9.7 | 18.4 | yes / yes | dark: window card present, mock has none (data state) |
| 14 Enter code | 5.5 | 5.7 | yes / yes | badge "Caretaker" now |
| 15 Report problem | 9.7 | 10.6 | yes / yes | |
| 16 Resolve | 11.0 | 11.4 | yes / yes | |
| 17 Receipt | 4.2 | 7.4 | yes / yes | |
| 18 My lettings | 16.0 | 20.6 | yes / yes | list data differs; header total counts holds only |
| 19 Inbox | 8.0 | 9.1 | yes / yes | |
| 20 Settings | 10.4 (7.8) | 10.9 | yes / yes | Appearance row is new, correct |

I looked at pair sheets for light 05-07 and 17-19 and dark 01-16 (mock beside app); the rest rest on the shares, which match round 7 for light. No screen changed structure. Differences I saw are data (statuses, dates, "Landlord Ngozi" for "Alhaji Musa Bello"). Not one A on phones.

- **System dark mode:** Playwright `colorScheme: dark` gives the dark theme on all 20 screens; light gives light.
- **Appearance row (390):** on a dark phone, choosing Light shows the light theme at once ("Light is stored on this phone. Pick Follow my phone to go back."), and it **persists after a reload** (seen). On a light phone, choosing Dark persists after reload (seen). "Follow my phone" resets it (clicked; effect on next load not re-checked). C: the label "Follow my phone" sits tight against the segment edge at 390.
- **412 and 430:** no horizontal overflow on any of the 40 captures per width (scrollWidth equals innerWidth).

## Desktop frames (my captures; mock pair not inspected, see 2)

| Frame (width, theme) | What I saw | Class |
|---|---|---|
| Today 1440 light | 7 cards in three columns, insight sentence, buttons per card, dock bottom centre | ok |
| Today, dock | Dock lights **Lettings** while on Today | C |
| Command bar `/` and Ctrl+K 1440 | Opens with screen list and "only takes you somewhere" line; **typing does not fill the field** (N1) | A |
| Dock hidden after scroll 1440 | Hides on scroll, handle stays (w1440-light-dock-hidden) | ok |
| My lettings 1440 light/dark | List, filters with server counts, detail, "More filters" | ok |
| My lettings 1024 light | List plus "Pick a letting" prompt, readable | ok |
| My lettings detail 768 dark | **Only a spinner** under "All lettings" at the time of capture (about 5 s) | B (N5) |
| Letting detail 1440 | Header, next step, window, money, part payments, timeline | ok; pickup "10 Dec 2032 · 2203 days left" is dev data (C) |
| Lock pane 1440 | Sticky header, **large empty gap** between header and the amount card, buttons at bottom | B (N4) |
| Keypad pane 1440 | Same empty gap; wells empty; no code visible | B |
| Explore 1440 light/dark | Filters left, grid of 4 columns, "Verified first" sort, 60 flats | ok |
| Explore `?state=Kaduna` | URL filter applies (53 flats, field shows KADUNA, "Clear all filters") | ok; text is upper case (C) |
| Flat detail 1440 light/dark | Two columns; header chip **"Pending verification"**, card **"Verified"**, tag **"Unverified"** | C (known) |
| Post a flat steps 1 to 3 | Steps in one tab row, rule check right; tab row crowds the heading "Honest amounts"; big void under the form | C |
| New letting 1440 (agent, caretaker) | One column of full-width fields in a 900 px column, a banner repeating the page title, success strip hidden under the sticky banner after Send | B (N4) |
| Caretaker fee | Fee chips hidden, "Your fee ₦0", "No agency fee" line; Agent with two links: no chips until a landlord is picked | ok |
| Check quote 1440 | Two columns; **dock covers the main button and its note** at the top scroll position | C (scrolls) |
| Inbox 1440 light/dark | Two panes, list left, "Pick a notice to read it here"; rows truncated with "..." | ok |
| Resolver console (08030000005, a resolver login exists) | "Resolve disputes", 1 open case, "Pick a case" right | ok |
| Settings 1440 | Section list left, **no active section marker**, Appearance card present | C |
| Settings scrolled | Dock covers "Sound and haptics" title mid-scroll (normal) | ok |

## Keyboard and browser (real Chromium)

| Check | Result |
|---|---|
| Tab from the page | First Tab lands on the Flutter view, **five Tab presses before the first card button**; then card buttons, with the same label twice for some cards ("Open the keypad" twice) | 
| Focus visibility | A focused text field shows a clear ring and caret (My lettings search). On Today the screenshot after 22 Tabs shows **no visible ring on a card button** (could be the wrong moment; B) |
| Top bar and dock in tab order | **Not confirmed**: my label reader showed empty names for the semantic nodes; first 22 Tabs did not reach the top bar or dock |
| `/` and Ctrl+K | Both open the bar. **Typing then does nothing** (field not focused; clicking the trigger and typing also gives an empty field) |
| Back and Forward | `/post-flat?step=1` → `?step=2` → `/explore` → `/lettings` → `/lettings/MG-KD-7A7B95`; four Backs return exactly in reverse; Forward gives `?step=2`. Pass |
| Explore URL filters | `#/explore?state=Kaduna&beds=2` kept and applied. Pass |
| Reload | Session kept (no sign-in screen), hash `#/lettings/MG-KD-7A7B95` kept, the row is highlighted and the detail loads after about 8 to 14 s (first look at 6 s was a spinner) |
| Text selection | `window.getSelection()` stays empty after double and triple click. The app draws on a canvas, so DOM selection does not show; I did not confirm selection by eye (unverified) |
| After sign-in at 1440 | Lands on `#/explore`, not Today (both scripts). The build notes say wide `/holds` goes to Today. B |

## Journey on desktop 1440 (caretaker Musa, landlord Chinedu Eze, tenant Amina; `MG-KD-AA4EA1`)

| Step | Result |
|---|---|
| Draft in the New letting form (rent, landlord phone, city, street, tenant phone, date typed in the picker's pencil mode) | Pass: "Draft ready ... total hold ₦1,200,000"; but the strip is **partly hidden under the sticky banner** (N4). Date past 2 years shows "Out of range." |
| Landlord locks in the pane | Pass: "Account locked · Ready for tenant", payout card shows •••• 8821 |
| Tenant: deed, Continue to bank transfer | Pass, transfer card with account number and Copy |
| Part payment (webhook ₦528,000) | Pass: pane shows still to send, deal stays unfunded |
| Rest (webhook ₦792,000) | Pass: deal `funded` |
| Landlord marks keys ready | Pass: deal `dispatched` |
| Agent hands over via keypad pane | Pass: deal `arrived`, **no code visible**, wells empty |
| Tenant "Test the keys": codes request blocked | **Not shown as a sentence** in this run (the script's blocked-request step timed out); round 7's phone result stands |
| Tenant extends once | Pass: "Extended once", window moves +48 h |
| Tenant reveals codes | Pass: Release and Reject shown; **hidden after 32 s** with "Codes hidden ... Show the codes" |
| Agent keys the release code | Pass with the right code: "Released · Both paid ₦1,200,000 to Landlord · ₦0 to You", deal `completed_released` |
| Receipt PDF | A **fresh session** downloads `MG-KD-AA4EA1-receipt.pdf` (4,655 bytes, `%PDF-1.4`, no code value inside). The tenant session that was already open showed the button **greyed** (N2) |
| Over-cap listing (Post a flat, agency 20%, Kaduna) | Server sentence shown: "That did not work. Agency fee of 20% exceeds the Kaduna State cap of 10%. Kaduna is a platform rule, not state law. The fee check ran when you opened this listing." Pass |
| Caretaker with fee, no payout bank, DOUBLE_LETTING | Not run on desktop (see 3) |

## A items, ranked

1. **N1 (A, high): the command bar cannot be typed into.** `/`, Ctrl+K and a click all open it, but the field is not focused and typed text does not appear, so letting, flat and person search is unusable from the keyboard. Seen twice (kb2.log and kb-cmd-typed.png). Not checked: whether a person clicking inside the field can type (I clicked the trigger, not the field).
2. **N2 (A, medium): the panes go stale after an action.** After the agent released, the agent's own pane kept "Enter the tenant's code" and "Keys ready to test", and the tenant's open session kept "Test the keys" and a greyed receipt button until a fresh load. A person who stays on the screen sees an old state and a disabled button for a finished deal.
3. **N3 (A, medium, needs a decision): every open of "Test the keys" issues new codes.** My API reveal gave 4186, the next screen open 9108, the next 9250. A tenant who reloads after telling the agent a code makes that code wrong ("Code not accepted. That code is not right.").
4. **N4 (B, medium): the desktop panes and New letting are phone screens in a taller box.** Lock and keypad panes leave an empty gap under the header, New letting is one full-width column with a banner repeating the title, and the "Draft ready" strip hides under the banner.
5. **N5 (B): slow detail loads.** 768 dark detail showed only a spinner; reload took 8 to 14 s to fill the detail. On mobile data in Kaduna this will look broken.
6. **N6 (B, unverified): tab order and focus.** Five Tabs before the first control, double stops on cards, no ring on the focused card button in my capture, top bar and dock not reached in 22 Tabs, text selection not confirmed.
7. **N7 (B): landing at 1440 is Explore, not Today.**
8. C: dock covers a button at the top scroll position on Check quote; Settings has no active section; status chip and tag disagree on Flat detail; Post a flat step tabs crowd the heading.

## Security and leak sweep

- Network: 144 responses from the keyboard and desktop sessions. Keys found: `code` only in `/states` (state codes), `token` only in `/auth/login` (the sign-in). No `release_code`, `reject_code`, invite, share or buyer-link keys, no password echoes.
- DOM text of the signed-in Today page: no 4-digit code, no 32-character token, no invite link.
- Console: only the Chromium "GPU stall due to ReadPixels" warning (4 per run); no page errors, no app errors in 120 phone captures.
- Codes show on screen only in the tenant's "Test the keys" pane and hide after 32 s; the agent keypad shows no code (empty wells, then the digits typed by the agent).
- Receipt PDF contains the words "Release Code" but no code value.
- Sandbox honesty labels: "Sandbox · simulated" pill in the top bar on every desktop capture; "Simulated SMS proves nothing about who owns a number" in Settings; "Sandbox: simulated" on Flat detail. Not checked: the same on every phone screen beyond those in the 20 captures.
- Naira glyph: ₦ everywhere I looked (no "N" or "NGN").
- Overflow: none at 1440, 1024, 768 (five routes), 390, 412, 430.

## Not checked / risks

Desktop mock pairs, DOUBLE_LETTING/no-bank/caretaker-fee refusals on 1440, caretaker-blocked-codes sentence on 1440, 768 and 1024 for most screens, device, screen reader. The widest risk is N1: it blocks the one keyboard feature the desktop is built around.
