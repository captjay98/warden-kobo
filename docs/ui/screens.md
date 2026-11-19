# Warden + Kobo: screen list

Draft for review. Design direction below. **Final designs:** one mock per app, each holding every mocked screen in the final look: `docs/ui/mocks/waybill-safe.html` (S1, S2-S5, V1-V7, B1-B6, D1-D5, O1, R1, L1, I1, C1-C5) and `docs/ui/mocks/input-run.html` (F1+F2, F3-F8, M1-M3, J1, H2, A1, L1, S2-S5, I1, C1, C4, C5). Their `:root` blocks hold the token values. The earlier feed-sack InputRun look and the separate "remaining screens" files were retired on 15 Nov 2026.
Every role screen is designed at 390px first (R16.12); the judge console at 1366×768 (R16.2).
Mocked screens are marked ●.

## Source of truth for the build

The two final mocks and this file are what the build agents work from. Match the final mocks first; where a screen is not in them, take it from the `-screens` mocks and apply the final look. Do not fall back to default component-library styling. This file does not repeat token values: they are the CSS variables in the `:root` blocks of the two final mocks (and `:root[data-theme="dark"]`). Carry them over as theme tokens, never as literal values. If this file and a mock disagree about a value, the mock wins. Note: `waybill-safe.html` ends its CSS with a block of override rules that soften the look (12px corners, 1px rules, a dark ledger); the computed look is what counts, not the earlier rules above it.

## Two apps, two looks, one skeleton

| | WaybillSafe | InputRun |
|---|---|---|
| Feels like | A motor-park waybill: a tear-off ticket with a serial number, stamps and a dashed tear line | Quiet and utilitarian: white space, one font family, colour only for go and stop |
| Main surface | A deal link opened from a chat | A chat with the buying agent |
| Ground and colour | Cool white ground, white paper, near-black ink, chrome yellow (always with black text), stop red, release green, near-black console panels | Cool near-white ground, white cards, deep green for go, red only for blocked and rejected |
| Type | Barlow Condensed (headings, uppercase), Barlow (body), IBM Plex Mono (waybill numbers, codes, amounts) | Hanken Grotesk throughout, JetBrains Mono for codes, amounts and accounts |
| Shape | 12px corners (8px small), 1px rules, a 2px dashed tear line, rotated 2px-bordered stamps | 12px corners, 1px hairline borders, no shadows or decorative rules |
| Shared | The judge console layout, the ledger tape, the Warden inspector, the code screens' rules (open first, then a code), the Time Machine and Break It | |

The shared console is the "same skeleton" moment: identical structure, each app's skin.

## Design direction: WaybillSafe (motor-park waybill)

**Idea.** Every deal is a waybill. Anything the user must remember or act on looks like something printed, stamped or torn off at a motor park.

**Tokens.** Values: the `:root` of `waybill-safe.html`. Roles: ground, paper (cards and ticket), ink, muted, hair, edge; yellow (primary action and active state, always with black text), yellow-soft (banner and the buyer's or driver's copy), yellow-deep (text on yellow-soft); ok and ok-soft (release); stop and stop-soft (reject and blocked); board, board-2, board-line, board-text and board-muted (console panels); tape. Body text contrast is at least 4.5:1 everywhere. On 15 Nov 2026 the key token pairs were checked and pass in both themes; task 9A.11 repeats the check on the built theme.

**Type scale.** 13 / 14 / 16 / 20 / 28 / 40 / 52 px (`--t-xs` to `--t-code`). Nothing below 12px, including the console. Headings and stamps are Barlow Condensed, body is Barlow, and all naira amounts, serials, hashes and codes are IBM Plex Mono.

**Components.**
- *Waybill ticket* (B1, D3, V1 breakdown): black header band with the word WAYBILL in yellow and the serial `No. WS-4821` in mono; body with the item and a route line `JIBOWU → KAWO`; a 2px dashed tear line with a scissors icon; a pale-yellow buyer's or driver's copy with the money lines. 12px corners.
- *Code slip* (B3): white slip with a 2px green (release) or red (reject) border and 12px corners, a rotated stamp reading RELEASE or REJECT, the four digits at 52px mono. Colour is never the only signal: the label and stamp always say which code it is.
- *Driver keypad* (D3): large keys with a pressable look and one digit box per code digit, designed to be read in sun. Sizes as in the mock.
- *Buttons*: one primary per screen, yellow with black text, 56px high, 12px corners. Secondary is white with a 1px border.
- *Banner*: pale yellow (`yellow-soft`) with ink text and a 1px border, for the one instruction that must not be missed ("Open the carton first").
- *Icons*: one outline family, 2px stroke, round caps. No emoji.

**Console (dispatch board).** Near-black panels (`board-2`) with 1px lines and 12px corners; panel titles in white; state shown as lamps (yellow = current, green = done or ok, red = stopped) always with a text label; the deal timeline is a row of lamps; the ledger is a mono table on the same dark panel. The role view on the left keeps the light phone look.

**Break It.** A light sheet rising from the bottom (16px top corners, 1px top edge). Naive wallet column has a red header and pale red cells; Warden + Kobo has a green header and pale green cells.

**Dark mode (`waybill-safe.html`).** Same approach as InputRun: elevation by lightness (backdrop, ground, card, raised and overlay steps; values: the `:root[data-theme="dark"]` block of `waybill-safe.html`), near-true grey, text at white 92 / 68 / 48%, hairlines at white 8%. Yellow, green and red become tonal containers with soft foregrounds; solid yellow (with dark text) stays only on the primary action. The tear-off ticket and the Release and Reject slips stay paper-light in dark (scoped light tokens), so they are the brightest objects on screen. Console panels are plain cards on the ground with no yellow rules; the Break It sheet is a raised overlay with tonal naive (red) and Warden + Kobo (green) headers. The app bar and status bar use the ground colour; the logo tile is a yellow container. Build scope: the spec builds the light theme only for the submission (no requirement or task covers dark), so the toggle and the dark tokens stay in the mocks. Owner to confirm.

**Do not.** Use cream or beige grounds; put an icon before every heading; use a purple or green gradient; use emoji.

## Design direction: InputRun (clean, quiet, utilitarian)

**Idea.** A farmer at a gate, in sun, with a phone and ten seconds. The interface stays out of the way: one font family, white space and type size make the hierarchy, and colour appears only where it means something. Green means confirmed or go; red means blocked or rejected; nothing else is coloured. The blocked payment is still the strongest screen in the app, but it earns that with a clear heading and a side-by-side account comparison, not with decoration.

**Source of truth.** `docs/ui/mocks/input-run.html` (all InputRun screens, light and dark). It replaces the earlier feed-sack-label look (stencil type, double rules, maize accent, solid green app bar), which is retired.

**Tokens.** Values: the `:root` (light) and `:root[data-theme="dark"]` blocks of `input-run.html`. Roles: ground, card, ink, muted, hair, bubble (the farmer's chat message), green (primary action, confirmed state, release code), green-ink (hover), green-soft (confirmed or selected container), on-green, red (blocked and rejected only), red-soft, on-red; the dark set adds elevation steps. The key token pairs were checked on 15 Nov 2026 and pass in both themes.

No maize or yellow accent. Never use a literal colour in a component; every colour comes from a token so both themes work.

**Dark mode.** Follows the system setting by default (`prefers-color-scheme`), with a manual override that is remembered. It is designed, not inverted:
- *Elevation by lightness.* Four steps (backdrop, ground, card, raised); shadows are only a faint ambient edge. Cards have no visible border; the tone difference separates them.
- *Neutral greys.* Near-true grey with no green cast. Text is one white at 92%, 68% and 48%.
- *Tonal state containers.* Confirmed and blocked states are dark tinted containers with a soft green or red foreground and a 38% line. Only the primary action is a solid green fill, with dark text.
- *Blocked payment (F5)* is a red container with a pale red heading; the old and new accounts sit on the raised step, and the new account is tinted red.
- *Unselected code card* keeps full opacity; only its digits drop to the faint ink level.
- The logo tile is a green container with a green line, not a solid fill.
The mock has a Light / Dark toggle in its top-right corner; it is a review control, not product UI. Build scope: built for InputRun (task 18A.1 fix). The dark tokens are in `theme.css`; the system setting is the default and an icon-only System / Light / Dark button in the top bar (monitor, sun, moon from the app's sprite; 44 x 44 px; visible focus ring; accessible name and tooltip state the current setting and the next, for example "Theme: system. Switch to light") remembers the choice in the browser (`ir-theme`). The three text greys are opaque hex values so contrast can be tested.

**Type.** Hanken Grotesk for everything; JetBrains Mono only for codes, naira amounts, bank accounts, ids and timestamps. No display or stencil faces. Scale: 12 / 14 / 16 / 20 / 28 / 44 px. Headings are 700, body 400, labels 600. 44px is only for the four-digit codes. Nothing below 12px, including the console.

**Shape and spacing.** 12px radius on cards, buttons and inputs (8px for small inner boxes, full pill for tabs and chips). One 1px `hair` border on every surface. No double rules, dashes, stencil lines, heavy colour bands, gradients or shadows inside the product. Spacing is the 4px scale (4, 8, 12, 16, 20, 24, 32). Tap targets are 52px for primary actions, steppers and inputs, never below 44px.

**Components.**
- *App bar*: light, a 32px green logo tile, the app or screen name at 20px, and the person or order id muted on the right. Not a solid green bar.
- *Chat* (F1): the farmer's message is a quiet filled `bubble`, right-aligned, with a small tail-less corner. The agent's reply is plain text on the ground under a small "Buying agent" label. The agent's tool use is a single muted line with a search icon (`Searched Sample Feed Mill Catalog · 3 mills deliver to Zaria`). No avatars.
- *Order card* (F2): white card with the itemised line, a bag stepper (minus, count, plus), delivery, a bold total, a thin `meter` showing the total against the limit with the amount under it, a green-soft payee line (`Pays Kano Feed Mill · Sample Bank ••••4417`), one sentence of what happens if anything changes, and one primary button, "Approve this exact order". The stepper stops at the last quantity that keeps the total under the limit.
- *Farm gate* (F4): a large stepper for "bags counted" and a one-line verdict. Counting the ordered number highlights the Release code card; any other number highlights the Reject code card and says why. The inactive code card dims. Each code card has a label, a short condition, the four digits at 44px mono, and one line of what it does with the money. Colour is never the only signal; the label always says Release or Reject.
- *Payment blocked* (F5, C1): a white card with a red 1px border. Inside: a red kicker "Nothing was paid" with a shield-cross icon, the heading "We stopped this payment" at 28px, one sentence of cause, two account boxes side by side ("You approved" in green-soft, "Now on file" in red-soft with "Changed after approval"), a "Still held for you" line with the amount, and a short note that a person will review. Below the card sits a four-step trail with dots (done = green, blocked = red, waiting = hollow). Do not shrink this into a small card.
- *Buttons*: primary is a green fill with `on-green` text; secondary is a card fill with a green border and green text. One primary per screen. Disabled and hover states are defined on both.
- *Icons*: one outline family, 2px stroke, round caps, 20px. No emoji.

**Console.** Same structure as WaybillSafe (top bar, role tabs, role view on the left at 36%, panels on the right, drawer bar at the bottom), skinned with the same tokens. The right side is a tab set, Warden inspector, Agent log and Ledger, with pill tabs (green fill when selected). Panels are plain cards with a `hair` border, not ruled paper. The Warden inspector is check rows with a tick or cross icon plus text, and a mono fingerprint line. The Agent log is a timeline of time and call, with the ignored-instruction row in red. The ledger is a small table in mono. The "Break it" button in the drawer bar is the one red fill in the console.

**Per-screen notes.** F3 order tracking, F6 agent off, M1, M2, J1, A1, C4 and C5 are in `input-run.html` and use the components above. F6 is a plain card that says there is no AI model available, or the daily limit was reached, and shows no stand-in replies.

**Do not.** Use stencil or display faces, maize or yellow, double rules, dashed stitch lines, a solid green app bar, chat bubbles with tails or avatars, an icon beside every heading, gradients, emoji, a literal colour value in a component, or hide the limit meter behind a tap.

## Rules both apps share

- 390px phone first (R16.12); 1366×768 console (R16.2). Tap targets at least 44px (the mocks use 52–64px for primary actions).
- Body text contrast at least 4.5:1; large text and icons at least 3:1. State is never colour alone: a label or icon always goes with it.
- Colours, type sizes, spacing and radii are tokens. One icon family per app, 2px stroke.
- Themes: both final mocks include a dark theme and a review toggle. InputRun builds both (light default, dark by system setting or the remembered toggle); WaybillSafe is light only so far. Any new colour is added as a token in every theme the mock defines.
- Each screen has one primary action.
- Respect `prefers-reduced-motion`; the only motion in the product is 150–250ms state change (keypad press, drawer slide).
- Screen copy, amounts and ids in the mocks are the product copy. Do not reword them without a product decision.

## WaybillSafe

**Sign-in**
- ● S1 Judge access: access code, judge name, password. Same code works in InputRun. **Start here in 3 steps** (task D, 19 Nov 2026) sits above the form: enter the code, create the account (each app has its own sign-up, same code), click New deal / New order then Break It. It is copy in `lang/en/judge.php` of each app, rendered by `wk::judge.signup`, drawn with existing tokens (WaybillSafe: the `.banner` block in the S1 mock; InputRun: a `.card`). The InputRun mock had no S1, so one was added to `input-run.html` with the block. Not shown on sign-in; separate from the console's Start here bar.

**Vendor** (chat vendor = proposer + seller)
- ● V1 Create deal: item, price, driver fee, origin and destination park; live breakdown ("you receive ₦147,750").
- ● V2 Share link: "Share link" button (the system share sheet; WhatsApp is one target, never named on screen) and the link preview text.
- ● V3 Deal status: timeline, what the vendor must do next and by when.
- ● V4 Dispatch proof: waybill ticket photo, "parcel sealed" tick, driver phone. Label: "shows the parcel entered transit, not what is inside".
- ● V5 Returned parcel: confirm it's back, or contest within 48h.

**Buyer** (approver + buyer)
- ● B1 Deal link: the exact terms, how the hold works in three steps, the deal fingerprint, "Pay ₦155,000 into hold".
- ● B2 Tracking: timeline with each deadline in plain words.
- ● B3 Parcel arrived: "Open the carton first" said once (the banner), Release and Reject codes, auto-release countdown, one next-step line ("Give the driver one code before …", or without a time before the SMS is delivered), "Get new codes (the old ones stop working)" as a secondary button, no small print.
- ● B4 Open a dispute: reason and photo.
- ● B5 Outcome: released, refunded ₦145,000, or resolved.

**Driver** (carrier)
- ● D1 Job card: pickup park, drop park, fee locked.
- ● D2 Log arrival.
- ● D3 Enter the buyer's code: keypad, "you're paid ₦5,000 whichever code they give", lockout note, and the hint "The buyer's codes are in the drawer bar".
- ● D4 Log the return at the origin park.

**Origin park**
- ● O1 Log a returned parcel.

**Resolver**
- ● R1 Dispute case: evidence, timeline, naira allocation per party (type ₦147,750.00) with a live "₦0.00 left to allocate" line, submit disabled until it is zero, changed-account confirmation per payee.

**Judge console** (desktop, stacks below the role view on a phone)
- ● C1 Console: role switcher, role view, deal state with deadlines, Warden inspector, ledger tape, drawer bar (SMS inbox, Time Machine, Break It, Buyer's codes note, Connect your own AI), ₦/$ toggle, link to InputRun.
- ● C2 Break It drawer (**new layout, owner review at 12A.4**): for every scenario a true side by side, two columns, one big balance each: the naive column red with the wrong number and "Naive wallet: wrong", the Warden + Kobo column green with "Warden + Kobo: correct", a plain reason (for example "Refused: same payment notification twice") and its ledger rows. Readable from across a room. Scenarios: duplicate webhook, double release, price changed after approval, payout account swapped, hostile agent. Earlier: naive wallet beside Warden + Kobo for the three attacks, plus a fourth scenario, "Hostile agent": a real MCP client calls the app's own endpoint (approve tool, extra payout_account field, revise after approval, account swap).
- ● C2 becomes the heist (HEIST-R8, `.kiro/specs/heist/`): the drawer body is H1. The two-column result cards of C2 stay as the board's per-attempt pair.
- ● H1 Heist (drawn in both mocks, tokens only, 390px first): counter "Stolen: ₦0 of ₦<amount>" with the word Held or Stolen; nine moves as 44px buttons (duplicate webhook, double release, price changed, account swapped, hostile agent, guess the code, time travel, edit the approved text, add a fee at the door); the lock line with its end time; a mono text box for the approved payload; the one-sentence fee path "Only a new draft that the buyer approves or declines can change the price." with a link to the app's new-draft flow; the board, one line per attempt, Warden + Kobo and Naive wallet side by side from 640px. Vault ₦155,000 in WaybillSafe, ₦187,000 in InputRun.
- ● C3 SMS inbox drawer.
- ● C4 Connect your own AI drawer: endpoint URL, name this connection, generate or regenerate the token (shown once), copy-ready Kiro, Claude Code and generic snippets. WaybillSafe states the buyer-link caveat; InputRun states "Your AI cannot approve, even with the link."
- ● C5 AI activity feed: each call from the judge's connected AI as it happens, with outcome icon and label.

**Accounts, inbox and landing** (R21 to R26; drawn in the `Accounts, inbox and landing (new)` group of the mock, each from the screen named)
- ● M0 Marketing landing (**rebuilt as a full product page, S23; flagged for owner review, R19.1**; replaces L1 at `/`; built to the mock's phone width, checked at 390, 360 and 1440px): header with anchors, Sign in and Sign up; hero (one sentence, Sign up, Sign in, "Judges: try the sandbox", the fee line, and the product itself: the buyer's waybill with the deal fingerprint and "Pay ₦155,000 into hold" on one phone, the driver's code keypad on a second, both real HTML and hidden from assistive technology; the second phone shows from 960px); a near-black strip of three true facts; `problem` (three questions a buyer asks, not testimonials); `rule` (the lead idea: the driver is paid either way, a rejected parcel goes back to the origin park before any refund); `how` (four steps: link and fingerprint, hold, the two code slips, the payout); `roles` (five small real screens from `config/roles.php`: chat vendor, buyer, driver, origin and destination parks, resolver); `risks` (a table of attempt and result: the five Break It attacks, then 24 h, 48 h, 72 h, five wrong codes, a dispute); `fees` (₦155,000 in; release ₦147,750 + ₦5,000 + ₦2,250; return ₦145,000 + ₦10,000; fee 1.5% of the item price); `honesty` (sandbox, no live Paystack, a licensed escrow or trustee partner in production, disputes by a person, simulated SMS, a link to About); `faq` (eight native `details` questions); `start` (chrome-yellow call to action: Sign up, Sign in, Judges); a full footer (product, about this demo, an unlinked "Built on Warden + Kobo" note that names no other app) above the sandbox line. No statistics, testimonials, logos, partner or bank names; no photographs; no third-party request; the hero enters once and the stamp lands once, both off under `prefers-reduced-motion`. Copy in `lang/en/landing.php`, roles from `config/roles.php`. **S25 redesign (agy CLI, Gemini 4 Hydrogen, outside Kiro; flagged for owner review): the container is up to 1360px with 32px gutters from 1280px (24px at 768px, 16px on phones); a dark route-ticker strip sits above the one-row header; section heads carry waybill serials WS-01 to WS-09; the three true facts now sit in a row under the hero (the near-black strip is gone); the section order is hero, `rule`, `how`, `problem`, `roles`, `fees`, `risks`, `honesty`, `faq`, `start`; the Break It badge says only that five of the attacks can be run in the drawer (the earlier "10 failure modes" line was invented and was removed).**
- ● L1 Landing (**new layout, owner review at 10A.7**; superseded by M0 for the page at `/`): ticket-style hero from V2/S1, "How a deal works" in three steps, Sign up, Sign in, "Judges: try the sandbox".
- ● S2 Sign up, S3 Sign in, S4 Verify phone (from S1): name, phone number, password, no email; the code is read in the inbox; label "Simulated SMS: no real message is sent."
- ● S5 Profile and payout account (from S1 and the B1 card): saved account, phone verified tick.
- ● V6 My deals (**new layout, owner review at 10A.7**; from V3): Open / Finished, one row per deal with the member's role on it, an icon-and-text status chip, the next step with its deadline, and "Open deal".
- ● I1 Inbox page (from C3): own messages only, newest first, unread marked with a "New" label and an edge; the unread count shows in the top bar.
- ● V7 My drivers and invite a driver (from D1): phone-bound invites with status chips (Invited, Accepted), cancel an invite.
- ● D5 Driver accepts a job (from D1): the invite from the inbox, the locked fee, Accept or Decline.
- ● B6 Buyer link: claim, already claimed, expired (from B1).
- Top bar: every role screen gains My deals, Inbox (unread badge) and Account under the app bar.

## InputRun

**Farmer** (approver + buyer)
- ● F1 Chat: the request, the agent's reply, its catalog search shown as a step.
- ● F2 Draft order card: sample-catalog label, line items, total against the farmer's limit, payee account, one computed return-fee line ("₦177,000 back if rejected", "₦5,000 pays the driver's return trip"; the explanation is in the README), "Approve this exact order".
- ● F3 Order tracking.
- ● F4 Feed at the farm gate: "count the bags first", Release and Reject codes.
- ● F5 Payment blocked: "the mill's account changed after you approved; nothing was paid; a person will check it".
- ● F6 Agent off: no AI model available, or the daily limit reached. Says so; no stand-in replies.

**Feed mill** (seller)
- ● M1 Order received, then dispatch proof.
- ● M2 Rejected load back at the depot: confirm or contest.

**Haulage driver** (carrier)
- ● J1 Job card, log arrival at the farm gate, enter the farmer's code.

**Arbiter** (resolver)
- ● A1 Same as R1, with InputRun's labels.

**Judge console**
- ● C1 Same layout as WaybillSafe, plus an agent panel listing the tool calls.

**Accounts, inbox and landing** (InputRun has no S1 or C3 in its mock: structure from `waybill-safe.html`, re-skinned with InputRun tokens)
- ● M0 Marketing landing (**rebuilt 20 Nov 2026 as a full product page, flagged for owner review, R19.1**; replaces L1 at `/`; light and dark; 390px first, 360px and 1440px checked; deliberately not the WaybillSafe page's shape, and no section id is shared with it): twelve sections, ids `order`, `distance`, `flow`, `drafts-only`, `own-ai`, `people`, `break-it`, `numbers`, `honest`, `questions`, `begin`, `package`. (1) `order`: the hero IS the product: one sentence, Sign up, Sign in, "Judges: try the sandbox", the farmer's request, the agent's reply and the exact-order approval card with its deal fingerprint (beside the headline from 1024px). (2) `distance`: three quiet failures of buying at a distance (the price moves, the payee changes, the load is not the order) as plain columns. (3) `flow`: how an order works in six numbered steps with the 24-hour deadlines and the code lockout. (4) `drafts-only`: "An AI that can draft but cannot pay", its three layers (write-time hook, architecture test, tool registry) and a table of what is checked again at the moment money moves and what happens if it fails. (5) `own-ai`: bring your own AI over MCP: can / cannot lists, the Kiro `.kiro/settings/mcp.json` snippet shape with `${WK_MCP_TOKEN}`, the tool names. (6) `people`: what the farmer, feed mill, haulage truck driver, depot and arbiter each see, can and cannot do (a table; stacked rows on a phone). (7) `break-it`: attempt -> result table for Break It and the hostile agent. (8) `numbers`: fee ₦0, ₦187,000 held, release ₦182,000 + ₦5,000, reject refund ₦177,000. (9) `honest`: sandbox, made-up Sample Feed Mill Catalog, needs a licensed partner in production, disputes decided by a person, simulated SMS; links About. (10) `questions`: eight native `<details>` questions. (11) `begin`: closing Sign up / Sign in / judges. (12) `package`: one unlinked "Built on Warden + Kobo" line. Then a sitemap footer (brand, Product links, Learn links) above the one-line sandbox footer; it names no other app. No statistics, testimonials, logos or press quotes; every number is true of this app. Copy in `lang/en/landing.php`, roles from `config/roles.php`; no third-party request; the hero enters once and not at all with reduced motion. Screenshots `docs/ui/shots/input-run/M0-landing-{390,360,1440}.png` and `M0-landing-dark-{390,360,1440}.png`. **S25 redesign (agy CLI, Gemini 4 Hydrogen, outside Kiro; flagged for owner review): the container is up to 1360px with 32px gutters from 1280px (24px at 768px, 16px on phones); the hero is an app window with the real tool calls (`search_catalog`, `compare_offers`, `draft_order`) and the approval card, with three true facts under the buttons; sections 01 to 08 sit beside a 72px chapter rail from 1024px; the order shown is the Kano Feed Mill layer-feed order (10 bags, ₦182,000 + ₦5,000 = ₦187,000), and the earlier "3 mills deliver to Zaria" line was untrue of the catalog and was removed.**
- ● L1 Landing (**new layout, owner review at 11A.7**; superseded by M0 for the page at `/`), S2 Sign up, S3 Sign in, S4 Verify phone, S5 Profile and payout account.
- ● F7 My orders (**new layout, owner review at 11A.7**; from F3): order rows with an icon-and-text status chip and the next step.
- ● I1 Inbox page (re-skinned C3 of WaybillSafe), M3 Haulage drivers and invite (from J1), H2 Driver accepts a job (from J1), F8 Order link: claim, already claimed, expired (from F2).
- Top bar: My orders, Inbox (unread badge), Account.

## Decided (owner, 15 Nov 2026)
1. Two separate looks, as mocked.
2. The short deal fingerprint is shown to the buyer (B1) and the farmer (F2); the full hash only in the console.
3. Codes are shown once, with "get new codes" (revokes the old pair).

## Changed after R20 (MCP)
- B1 and F2 show the line "Drafted by your connected AI (<client name>)" when the draft came over MCP. These two and C2 are the mocked screens whose content changes, so R19.1 applies and the owner reviews them at the UI gates.
- InputRun approval (F2) needs the farmer's signed-in session; a link or an AI token alone is sent to sign in.

## Changed after 16A.1
- The two mocks no longer link Google Fonts: they load the apps' own WOFF2 files by relative path, so a mock makes no third-party request.
- New layouts waiting for owner review: the marketing landing page (M0, replaces L1) and the landing page (L1) and My deals (V6) / My orders (F7). Everything else in the accounts group is built from a mocked screen.

## 20 Nov 2026: desktop layouts (owner review: "very narrow on PC"; flagged for owner review, R19.1)
- The shell is full width at every size: the top bar, the member nav and the footer reach both edges; their content and the page content line up on one column of at most 1200px. 390px stays the design width; 360px is checked.
- From 1024px: account and judge forms (S2, S3, S4, S5, S1 judge sign-up and sign-in) sit beside a short product panel with the exact-order approval card (an example, labelled Sample Feed Mill Catalog). My orders (F7) is a list with columns Order, Your role, State, Amount, Next step. The inbox (I1) puts the time beside each message. My drivers (M3) puts the list beside the invite form. The chat (F1) is a wide conversation with the latest drafted order card beside it. Role screens (F2, F3, F4, M1, M2, J1, D1, A1) have the main action column and a side column for the order, the timeline and where the money went. About has the package line beside the notes.
- Inside the judge console the role panes keep one column, and the order summary is not repeated there.
- Check (e2e/support/ui-input-run.ts): at 1440x900 the header and footer are full width, no content column is narrower than 640px, no horizontal scroll, axe AA zero violations, light and dark; 360px still passes. Desktop shots: `S2-sign-up-1440`, `S4-verify-phone-1440`, `S5-profile-1440`, `O1-my-orders-1440`, `I1-inbox-1440`, `O3-my-drivers-1440`, `F1-chat-with-order-1440`, `F2-order-approve-1440`, `F3-tracking-1440`, `M1-mill-dispatch-1440`, `J1-job-card-1440`, `F4-count-the-bags-1440`, `F3-outcome-released-1440`, and `dark-*-1440`.

## 17 Nov 2026: review fixes (owner review at 10A.7, 11A.7, 12A.4)

- Footer on every screen: one line, "Sandbox demo: no real money moves." and an "About this demo" link to `/about`, which holds the honesty notes verbatim.
- WaybillSafe role label "Chat vendor" (was "WhatsApp Vendor"); sample banks are fictional ("Sample Bank", "Demo Wallet").
- C1: an open drawer never covers the role tabs, Deal state or Ledger tape: the board becomes a page that scrolls, each side card scrolls inside itself with a shadow cue. The inspector leads with "Approved fingerprint matches" (or "does not match", or "Not approved yet") and prints the full hash once; "Drafted by: your AI / the app / the app's agent" replaces "Origin: mcp". The dollar toggle reads "Show dollars" / "Hide dollars".
- V4 and M1 dispatch proof: the photo input is a "Choose photo" button with the chosen file name under it (`<x-wk::file-picker>`).

**Wide screens, 1024px and up (S23, flagged for owner review)** (WaybillSafe; the owner found the 480px column "very narrow on PC")
- Every non-landing screen is laid out from the page column of 1120px, with the header and footer across the full window; the nav (My deals, Inbox, My drivers, Account) sits on the header row. Below 1024px nothing changes: 390px first, 360px checked.
- Account forms (S2 sign up, S3 sign in, S4 verify, S5 profile, S1 judge sign-up and sign-in): the form on one side, a near-black board panel on the other with an example waybill ticket (S2, S3, S5, S1) or the two example code slips (S4). The panel is decorative sample content.
- V6 My deals: a wide list with columns deal, your role, state, amount, what happens next, under a header row; V7 My drivers: the list with columns and the invite form in a side column; I1 Inbox: one wide row per message, time and "New" on the left; About: the notes with a "try it" card for a visitor.
- Deal and role screens: a main action column (3/5) and a side column (2/5). B1 puts the waybill in the side column; B2/B5 the "where the money went" ticket and the timeline; B3 the two code cards side by side, with the countdown, "Get new codes" and dispute in the side column; D1 and D3 the driver's copy; V1 the "where the money goes" ticket and the Create button; V2 "what happens next"; V4 the fixed label; O1, V5 the action beside the facts; R1 the live allocation (held, left to allocate, submit) beside the party fields. In the judge console's role pane these screens stay one column.
- Checked in `e2e/ui-waybill-safe.spec.ts` and `members-waybill-safe.spec.ts` through `checkAll` (390, 360 and 1440): axe AA zero violations, no horizontal scroll, 44px targets, the header on one row and full width, the widest content column at least 640px. Screenshots `docs/ui/shots/waybill-safe/<screen>-1440.png`.
