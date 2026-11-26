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
- ● S1 Judge access: access code, judge name, password. Same code works in InputRun. **Start here in 3 steps** (task D, 19 Nov 2026) sits above the form: enter the code, create the account (each app has its own sign-up, same code), click New deal / New order then Break It. It is copy in `lang/en/judge.php` of each app, rendered by `wk::judge.signup`, drawn with existing tokens (WaybillSafe: the `.banner` block in the S1 mock; InputRun: a `.card`). The InputRun mock had no S1, so one was added to `input-run.html` with the block. Not shown on sign-in; separate from the console's Start here bar. In-app v2: the guide is a closed disclosure titled "Start here in 3 steps".
- ● Waking line (cold start, 20 Nov 2026, both apps): S1 judge sign-up, judge sign-in, S2 Sign up and S3 Sign in. The first database action after about 10 idle minutes took 17 to 19 s live (`docs/notes/cold-start.md`). On submit the button is disabled (no double submit). If no answer has come after about 1.5 s (plain judge forms, `/js/warm.js` on `form[data-wk-wake]`) or 1 s (Livewire member forms, `wire:loading.delay.longest`), one line appears under the button: clock icon + "Waking up the database. This can take up to 20 seconds after a quiet spell." (`wk::accounts.waking`, `<x-wk::wake-note>`, `role="status"`, `aria-live="polite"`, 14px muted text). Account v2 (21 Nov 2026): the line is `display: none` until shown, so no blank space is reserved under the button; it opens below the button and moves only the foot. Drawn in the S3 mock of each app. Shots: `docs/ui/shots/{waybill-safe,input-run}/wake-judge-signup-{390,360}.png`, `wake-member-sign-in-390.png`, `wake-member-sign-up-390.png`.

**Vendor** (online vendor = proposer + seller)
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
- ● M0 Marketing landing (**landing v4, 21 Nov 2026, the owner's line-by-line review of v3; R19.1**; replaces v3 at `/`; static and cacheable: no session, no CSRF, `data-warm` on every sign-up and judge link, `/js/warm.js`; 390px first, 360, 768, 1024 and 1440 checked). Copy: `docs/ui/landing-v4/waybill-safe-copy.md`. The page markets the product to online vendors, buyers and drivers; judge words and the console screenshot live only in `judges`, plus the heist as a dare. No demo amount in a heading or claim (the sample deal appears once, inside the money card labelled "Example"); no deadline hours in the copy. (1) `top` hero: h1 `landing.hero.title` "The trust layer for Nigeria's online trade.", the plain sub-line `landing.hero.sub`, Sign up and Judges: try the sandbox, the micro-line; the visual is ONLY the buyer's pay screen on a phone (`hero-phone`), tagged once "Real app · sandbox data", the hero set lower under the header; no proof strip. (2) `promises`: Every side of the sale is covered, a route with three stops (origin park, on the road, destination park), the person, a benefit, one line. (3) `how`: How WaybillSafe works, four numbered steps. (4) `money`: Where the money goes, release, reject and cancel in general terms beside one Example card (live HTML, mono naira, pinned to PayoutPlanner) and the return-fee link. (5) `product`: What WaybillSafe does on every deal, six member screens (pay, tracking, dispatch, codes, keypad, released), no console chrome. (6) `roles`: Five people. One waybill. (7) `nigeria`: five rows beside the vendor's New deal form. (8) `safety`: Checks before every payout, two rows beside a live checks card; Connect your own AI (the MCP line once) and the compact honesty panel, every line. (9) `rob`: Rob this deal if you can, the dark band, the live counter from `GET /wk/heist-total` (fallback of the same height), the five Break It attacks by their button names, More attacks, the result, the judges button, beside the Break It board. (10) `judges`: A private sandbox for every judge, four rows and the dollar line beside the console. (11) `start`: the close and the footer, one `footer.closing`. Images: webp in `waybill-safe/public/images/landing/` with width and height, `fetchpriority=high` on the hero phone, `loading=lazy` below the fold; under 600 KB in total. "Escrow" appears once, in the honesty line. WhatsApp is not named. Copy in `lang/en/landing.php`, roles from `config/roles.php`. Shots `docs/ui/shots/waybill-safe/landing-v4-<section>-{1440,390}.png`.
- ● L1 Landing (**new layout, owner review at 10A.7**; superseded by M0 for the page at `/`): ticket-style hero from V2/S1, "How a deal works" in three steps, Sign up, Sign in, "Judges: try the sandbox".
- ● Account screens v2 (**21 Nov 2026, owner review: the desktop forms looked poor**; both apps; S1 judge sign-up and sign-in, S2 Sign up, S3 Sign in, S4 Verify phone, S5 Profile and payout account share one layout; drawn as A1 to A6 at the end of each mock). One column of 432px (27rem) centred in the page, one card with 24px padding on all sides, so the heading, fields, button and links share equal left and right edges at every width (InputRun's fields no longer stop short). Order inside the card: heading, one short line saying what the account is for (`accounts.lead.*` in the app's lang file), the fields (label above, a muted hint under the field where one helps: the phone field says "A Nigerian number, for example 0803 123 4567"), the button, the waking line, then a rule and the foot: the simulated-SMS note and the switch links ("Already have an account? Sign in", "Judges: try the sandbox"; judge screens say "Not a judge? Create a member account"). The waking line is `display: none` until it is needed, so no blank space sits under the button; after a slow submit it appears below the button and pushes only the foot down. The header has Sign in and Sign up links for a visitor who is not signed in (both apps, judge screens too). The footer is centred on every screen. The product panel stays removed (it carried a fake Approve button). Shots `docs/ui/shots/{waybill-safe,input-run}/account-v2-<screen>-{1440,390}.png`.
- ● S2 Sign up, S3 Sign in, S4 Verify phone (from S1): name, phone number, password, no email; the code is read in the inbox; label "Simulated SMS: no real message is sent."
- ● S5 Profile and payout account (from S1 and the B1 card): saved account, phone verified tick.
- ● V6 My deals (**new layout, owner review at 10A.7**; from V3): Open / Finished, one row per deal with the member's role on it, an icon-and-text status chip, the next step with its deadline, and "Open deal".
- ● I1 Inbox page (from C3): own messages only, newest first, unread marked with a "New" label and an edge; the unread count shows in the top bar.
- ● V7 My drivers and invite a driver (from D1): phone-bound invites with status chips (Invited, Accepted), cancel an invite.
- ● D5 Driver accepts a job (from D1): the invite from the inbox, the locked fee, Accept or Decline.
- ● B6 Buyer link: claim, already claimed, expired (from B1).
- Top bar: every role screen gains My deals, Inbox (unread badge) and Account under the app bar.
- ● H1 to H4 Site header v3 (**21 Nov 2026, owner review, both apps**; the landing and every page with the site top bar; drawn at the end of each mock): logo left, nav centred, actions right (Sign in a quiet link-button, Sign up the primary button; InputRun's theme toggle at the far right). The landing's nav is the page's anchors; a member's nav is My deals (My orders), Inbox, My drivers, Account. A page with no nav (account screens, About for a visitor) keeps logo left and actions right at every width. Below 900px a page with a nav shows logo left and the primary action (if any) and a Menu button right; Menu (`aria-expanded`, `aria-controls`) opens a full-screen panel with the nav and Sign in; Esc, the panel's close button or any link closes it; focus moves to the first link and back to Menu; the page behind is inert. Behaviour in the package's `/js/site-menu.js`, copied by `composer css`. Fixes the account header that set Sign in and Sign up beside the logo. Shots `docs/ui/shots/input-run/header-v3-{1440,390}.png`.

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
- ● M0 Marketing landing (**landing v4, 21 Nov 2026: the owner's v3 review applied; R19.1**; replaces v2 at `/`; light and dark; static and cacheable; 390px first, 360, 768, 1024 and 1440 checked; no section id is shared with the other app's page). Copy: `docs/ui/landing-v4/input-run-copy.md`. The page markets InputRun to farmers who buy through the AI buying agent; judge words only in `sandbox` and the heist. Ids `order`, `promise`, `agent`, `flow`, `payout`, `screens`, `people`, `local`, `checks`, `heist`, `sandbox`, `begin`. (1) `order`: h1 "AI procurement for Nigerian farms, from feed mill to farm gate.", the sub-line, Sign up and Judges: try the sandbox, the micro-line with the Sample Feed Mill Catalog; ONLY the farmer's chat on a phone (`hero-phone`). (2) `promise`: the route depot, road, farm gate. (3) `agent`: can and cannot, the AI activity feed (`agent-activity`). (4) `flow`: four steps. (5) `payout`: three outcomes beside one card labelled "Example · Sample Feed Mill Catalog". (6) `screens`: five real screens. (7) `people`: six roles. (8) `local`: four rows beside the order card (`local-card`). (9) `checks`: three rows beside the live five-checks card; Connect your own AI (the MCP line once) and the honesty panel, every line. (10) `heist`: the dark band, the live counter, the five attacks, the Break It board. (11) `sandbox`: four rows, the dollar line, the console. (12) `begin`: the close; the short footer and the sandbox line follow. Images: webp in `input-run/public/images/landing/` with width and height, lazy below the fold (CloudFront `/images/*` patch for the deployer: `docs/notes/landing-v4-inputrun-images.md`). Shots `docs/ui/shots/input-run/landing-v4-<section>-{1440,390}.png`.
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
- From 1024px: account and judge forms (S2, S3, S4, S5, S1 judge sign-up and sign-in) stand alone in one centred column (in-app v2: the product panel and its example approval card are gone, so a sign-up screen shows no approve button). My orders (F7) is a list with columns Order, Your role, State, Amount, Next step. The inbox (I1) puts the time beside each message. My drivers (M3) puts the list beside the invite form. The chat (F1) is a wide conversation with the latest drafted order card beside it. Role screens (F2, F3, F4, M1, M2, J1, D1, A1) have the main action column and a side column for the order, the timeline and where the money went. About has the package line beside the notes.
- Inside the judge console the role panes keep one column, and the order summary is not repeated there.
- Check (e2e/support/ui-input-run.ts): at 1440x900 the header and footer are full width, no content column is narrower than 640px, no horizontal scroll, axe AA zero violations, light and dark; 360px still passes. Desktop shots: `S2-sign-up-1440`, `S4-verify-phone-1440`, `S5-profile-1440`, `O1-my-orders-1440`, `I1-inbox-1440`, `O3-my-drivers-1440`, `F1-chat-with-order-1440`, `F2-order-approve-1440`, `F3-tracking-1440`, `M1-mill-dispatch-1440`, `J1-job-card-1440`, `F4-count-the-bags-1440`, `F3-outcome-released-1440`, and `dark-*-1440`.

## 17 Nov 2026: review fixes (owner review at 10A.7, 11A.7, 12A.4)

- Footer on every screen: one line, "Sandbox demo: no real money moves." and an "About this demo" link to `/about`, which holds the honesty notes verbatim.
- WaybillSafe role label "Chat vendor" (was "WhatsApp Vendor"; renamed "Online vendor" on 21 Nov 2026, landing v4); sample banks are fictional ("Sample Bank", "Demo Wallet").
- C1: an open drawer never covers the role tabs, Deal state or Ledger tape: the board becomes a page that scrolls, each side card scrolls inside itself with a shadow cue. The inspector leads with "Approved fingerprint matches" (or "does not match", or "Not approved yet") and prints the full hash once; "Drafted by: your AI / the app / the app's agent" replaces "Origin: mcp". The dollar toggle reads "Show dollars" / "Hide dollars".
- V4 and M1 dispatch proof: the photo input is a "Choose photo" button with the chosen file name under it (`<x-wk::file-picker>`).

**Wide screens, 1024px and up (S23, flagged for owner review)** (WaybillSafe; the owner found the 480px column "very narrow on PC")
- Every non-landing screen is laid out from the page column of 1120px, with the header and footer across the full window; the nav (My deals, Inbox, My drivers, Account) sits on the header row. Below 1024px nothing changes: 390px first, 360px checked.
- Account forms (S2 sign up, S3 sign in, S4 verify, S5 profile, S1 judge sign-up and sign-in): the form alone in one centred column (in-app v2: the near-black board panel with the example ticket and code slips is gone).
- V6 My deals: a wide list with columns deal, your role, state, amount, what happens next, under a header row; V7 My drivers: the list with columns and the invite form in a side column; I1 Inbox: one wide row per message, time and "New" on the left; About: the notes with a "try it" card for a visitor.
- Deal and role screens: a main action column (3/5) and a side column (2/5). B1 puts the waybill in the side column; B2/B5 the "where the money went" ticket and the timeline; B3 the two code cards side by side, with the countdown, "Get new codes" and dispute in the side column; D1 and D3 the driver's copy; V1 the "where the money goes" ticket and the Create button; V2 "what happens next"; V4 the fixed label; O1, V5 the action beside the facts; R1 the live allocation (held, left to allocate, submit) beside the party fields. In the judge console's role pane these screens stay one column.
- Checked in `e2e/ui-waybill-safe.spec.ts` and `members-waybill-safe.spec.ts` through `checkAll` (390, 360 and 1440): axe AA zero violations, no horizontal scroll, 44px targets, the header on one row and full width, the widest content column at least 640px. Screenshots `docs/ui/shots/waybill-safe/<screen>-1440.png`.

## In-app v2 (21 Nov 2026, from the in-app design review)

Layout, wording and disclosure only; every Livewire action is unchanged. The mocks carry the Break It disclosure; the rest is described here.

- **C1 Console.** Role view on the left. Right column, one narrow stack: Deal state, Warden inspector, then the Ledger tape behind a closed disclosure ("Ledger tape (N rows)"). "Show the 3 steps" is a text link in the Start here bar; "New deal" is its one button. Esc and a Close button shut an open drawer. The Resolver (Arbiter) tab on a deal that is not disputed says what puts a deal there and names the Time Machine, in place of "not waiting for a decision". InputRun opens on the approver's tab once a deal exists (config `warden-kobo.console.default_role`).
- **C2 Break It.** The five named attacks in one row. Guess the code, Edit the approved text and Add a fee at the door sit under one closed "More attacks" disclosure. The +24/48/72 block is removed (Time Machine drawer, same clock). The `timeTravel` action stays.
- **C4 Connect your own AI.** The honesty line, the endpoint, the name field and the token buttons; one client tab at a time (Kiro, Claude Code, Any MCP client) with a Copy button each.
- **S5 Profile.** The payout form and Save. "Connect your own AI" (with AI activity) is one closed disclosure beneath it.
- **S1 to S4 and the judge screens.** No side panel. One column, centred, 34rem wide.
- **A0 About.** The honesty block (sandbox, no live Paystack, licensed escrow or trustee partner, simulated SMS, disputes by a person, the MCP line; InputRun adds the Sample Feed Mill Catalog line), how it works, the example numbers, a few short questions and the return-fee rule (WaybillSafe, verbatim). About 350 words a page.
- **Judge on a member page.** `/deals`, `/inbox`, `/drivers` (`/orders` in InputRun) send a judge to `/console`.

## 21 Nov 2026: deal-deadlines and the Details disclosure (deal-deadlines D0.1, owner decision C1)

Every time on these screens is the deal's own window, read from the approved payload (a legacy deal shows the config defaults). Mocks: `docs/ui/mocks/waybill-safe.html` (`DW:V1`, `DW:B1`, `DW:B2`, `DW:B3`) and `docs/ui/mocks/input-run.html` (`DW:F2`).

- **V1 New deal.** One line under the two parks: "Hand it to a motor park driver within 1 day. It arrives within 4 days." (route defaults, updated when a park changes). A closed "Change the times" disclosure holds two selects (handover 12 hours to 3 days, delivery 12 hours to 7 days). The payout line names the deal's pickup window.
- **B1 Buyer pays.** Keeps the waybill card, the amount, one line on what happens at the park, the "You're agreeing to exactly these terms" line and the pay button. The deadlines, the return-fee line (the deal's own fee) and the fingerprint sit in one closed "Details" disclosure above the button, on the page and reachable by keyboard and screen reader.
- **B2 Tracking.** "The times you agree to" card beside the next step.
- **B3 Parcel is here.** Before the arrival message is delivered the pickup window is shown; after it, the countdown as before.
- **F2 InputRun approve.** The order card, the amount, one line on what happens at the gate and the approve button; deadlines, the return-back line and the fingerprint sit in one closed "Details" disclosure. "Your AI cannot approve, even with the link" stays outside it.

## 21 Nov 2026: tour fixes and shorter pages (owner decisions C1 to C5 and the desktop extension)

- **M0 landing v5, WaybillSafe.** Seven blocks: hero; "Every side of the sale is covered" with a strip of three facts under it (parks today, phone sign-up, small phones); "How WaybillSafe works" with where the money goes as the last step and its one labelled Example; "What WaybillSafe does on every deal" as three cards (terms locked, two codes, everyone paid at once), each screenshot behind "See the screen" below 900px and open beside the card above it; "Checks before every payout" with the compact honesty block; "Rob this deal if you can" with one judge line and the judges button; the close. Removed: "Five people. One waybill." (now one paragraph on About), the six-card grid, the judge sandbox section and the console shot, "Connect your own AI" (now on About). Nav: How it works, What it does, Safety, Try to rob it.
- **M0 landing v5, InputRun.** Eight blocks: hero; the promise with a strip of three facts (catalog mills by city, phone sign-up, a limit on every farm); the agent, with "Connect your own AI" and the MCP line inside it; "How InputRun works" with what you pay as the last step and its one labelled Example; three cards (order locked, count before code, mill and driver paid at once); the five checks and the honesty block; the heist with one judge line; the close. Roles moved to About; the local section became the strip; the sandbox section merged into the heist.
- **A0 About (both).** About 300 words: the honesty block unchanged, then "Who does what" (one paragraph), WaybillSafe adds "Connect your own AI" and "The ledger"; the numbers (labelled example), questions, and the verbatim return-fee rule. Durations come from the config default, called out as such.
- **C2 Break It.** The board shows the latest attack in full; earlier ones sit in one closed "Earlier attacks (N)" disclosure, one line each: attack, Warden's answer, stolen ₦0. Only the latest attack's result card shows.
- **C1 console ledger tape.** The disclosure keeps its open state across the 2s poll until the judge closes it.
- **F1 agent chat.** The last six messages, with "Show earlier messages (N)" above them.
- **B3 / F4 codes screens when no code can act.** In a dispute (or any state but arrived) the codes, "Show my codes", "Get new codes" and the dispute button are gone; the screen says "No code is needed now" and who decides (the resolver label from config/roles.php).
- **My deals / My orders.** Open drafts sit in their own group "Drafts waiting for you" under the Open list; expired drafts are in no list.
- **D2 Arrival, destination park staff.** Staff with a destination grant see the waybill, the route, the state and "Nothing for you to do on this deal"; the driver's job card and button are not shown to them.
- **B2 Tracking, payout stopped.** When a payout account changed after approval the stopped line says so in plain words.

## Polish pass (21 Nov 2026)

- **Account foot (S1 to S4, both apps):** one centred line, prompt then link, only the link linked; under a thin divider one quiet line routing between members and judges; the simulated-SMS note lives in the phone hint (S2, S3) and the code hint (S4); the inbox keeps its own note.
- **InputRun landing spacing (M0):** the promise is three padded stage cards and a separate three-fact strip; the agent is two equal panels (check and cross icons) beside a framed activity feed, with Connect your own AI as a ruled sub-block and one link; the flow is a single readable step column beside the Example card (amounts right-aligned); the screens are equal-height cards with reserved phone boxes (aspect ratio) on one baseline; the checks are one lead line, a swapped-payee callout and the five-check panel, then a compact two-column honesty block; the heist leads with the live counter, then the five attacks (bold name, one line), the Held callout, the judge line and button, the board framed; the close and the footer are separate, the footer in Product, Account and About columns. WaybillSafe's landing got the same spacing in CSS only.
- **Motion and haptics (both apps):** `wk-motion.css` and `wk-motion.js` from the package, loaded from the site's own origin. Buttons step on hover and press on click, linked cards lift 2 px, photos zoom to 1.03 in their frame, footer underlines draw, keypad digits pop, a wrong code shakes the code box once (text error kept), a success state gets a check pop, the Break It counter ticks, the waking-up line fades in, drawers and the mobile menu slide (200 ms), tabs fade in. Haptics only after a direct action: 10 ms on a digit, 30-40-30 on a wrong code, 20 ms on success; none under reduced motion and none on load. Under reduced motion everything rests and nothing is hidden.

## Design direction: MaiGida (Tubali Northern Nigerian rent escrow — Web + Flutter mobile)

**Idea.** Annual Nigerian rent escrow built on the Northern Nigerian Tubali architectural language: warm Makuba mineral plaster ground (`#f4ece0`), deep Tubali Terracotta (`#8d3314`), Kohl espresso ink (`#24160e`), Zazzau Green (`#15623a`), Crimson Stop (`#b42318`), and Northern Brass (`#e5c158`). Zankwaye roof pinnacles and carved Hausa clay diamond lattice give instant cultural authenticity without clutter. Visual-first, minimal text, ergonomic thumb-zone bottom docks, 4-tab bottom navigation (`Explore`, `Holds`, `Check`, `Inbox`), zero colored left-border stripes on Inbox cards, and native inline rule strips (no icon-in-box AI alert cards).

**Source of truth.** `docs/ui/mocks/mai-gida.html` (Flutter 390px product blueprint) + `.kiro/specs/mai-gida/{requirements,design,tasks}.md`. Self-hosted fonts: Besley (display/serif), Hanken Grotesk (UI body), IBM Plex Mono (amounts, codes, fingerprints). Plain user copy on all 23 screens (no `kobo` or `sha256` outside `/console`).

### MaiGida Surfaces (23 Flutter Mobile/Web Screens + Web Entry/Console)
- **Onboarding & Flexible 3-Path Verification (`01`–`05`):** `01` Sign Up, `02` Sign In & Recovery, `03` SMS OTP Verify, `04` Payout Bank (NUBAN + NIN Match), `05` Flexible Property Proof (Prepaid Meter # OR Postpaid/Estate Bill OR 10-sec Camera-Only GPS Live Video).
- **Explore & Listings Bridge (`06`–`08`):** `06` Explore Flats (Tier-1 Direct Verified + Tier-2 External Unverified, honest all-in Year-1 totals), `07` Flat Detail (One-Tap Lock for Direct / Invite Agent to MaiGida Hold for External), `08` Post a Flat (20-sec zero-friction `pending_verification` + optional upfront verification).
- **Quote Bot & Draft (`09`–`11`):** `09` WhatsApp Quote Checker & Link Importer (MCP), `10` Agent New Letting + Inline State Rule Strip, `11` Shareable Guest Invite (`/l/{token}`).
- **Lock, Transfer & Handover Prep (`12`–`15`):** `12` Landlord Ownership & Dagi Lock, `13` Tenant Deed Review (English/Hausa/Pidgin plain highlights + animated split bar), `14` Dedicated Virtual Account NIP Transfer (with CBN FBO honesty note), `15` Landlord Marks Flat & Keys Ready.
- **Handover, Dispute & Receipt (`16`–`20`):** `16` Tenant Key Handover & Single-Use Codes, `17` Agent Sun-Readable Keypad, `18` Open Dispute & Photo Evidence, `19` Human Dispute Resolver (with neutral 3-bullet evidence summary), `20` Stamped PDF Receipt & Year-2 Direct Renewal.
- **Hub & Account (`21`–`23`):** `21` My Holds Dashboard, `22` Clean Inbox (unread dots, zero left-border stripes), `23` Settings, Renewal & Security.
- **Web Surfaces (`M0`, `A0`, `C1`–`C5`, `H1`):** `/` EdgeCache Tubali landing (with real Flutter screenshots + `/wk/heist-total`), `/about` (verified Kaduna 2018, FCT HB. 2839, Lagos LASRERA + 2011 prime-area exemptions, CBN custody note), `/l/{token}` shareable preview, `/console` (Judge Console + 9-move Heist + Connect Your Own AI), `/app/*` (hosted Flutter Web build).
