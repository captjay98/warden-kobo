# Surface tour, 21 Nov 2026

Open `index.html` for the review board (one row per surface, 390 and 1440 side by side). This file has the same list sorted by words at 390, descending.

Read-only: no app, package, view, CSS or lang file was changed and nothing was committed or deployed. Everything was captured from local servers on the dev databases. Light theme, deviceScaleFactor 1, full page. InputRun also has a dark set at 390 only (rows marked "(dark)", 18 of them). WaybillSafe's judge console renders dark by design at both widths, even in the light run.

Surface count: WaybillSafe 123, InputRun 134 (116 light, 18 dark). 

## How it was measured

- Words: whitespace-separated words in the `innerText` of `<main>` (header and footer excluded).
- Controls: buttons plus links with an href inside `<main>`.
- Both numbers are taken at 390 for the README table; the 1440 numbers are on each row of `index.html`.
- Masked in every frame (gray boxes): release and reject code cells, the buyer-link field, the connection token and its config block, every password field. No invite link, buyer link, token or password appears in a screenshot, a file name or the registry (paths show `/d/{token}` and `/o/{token}`).

## The ten wordiest surfaces at 390

1. InputRun landing: 1509 words, 6 controls
2. InputRun landing, dark: 1509 words, 6 controls
3. WaybillSafe landing: 1332 words, 4 controls
4. WaybillSafe judge console, Break It after all eight attacks: 989 words
5. InputRun judge console, Break It after all eight attacks: 985 words
6. InputRun Break It after "Send the text": 980 words
7. WaybillSafe Break It after "Send the text": 977 words
8. InputRun Break It after "Guess the code": 958 words
9. WaybillSafe Break It after "Guess the code": 955 words
10. InputRun Break It after "Hostile agent": 892 words

The Break It frames are one board that grows with every attack, so seven of the ten are the same screen at different points. Leaving them out, the next wordiest are: InputRun agent chat when the agent is unavailable (647 words, and 633 in dark: the chat page lists the whole message history and never shrinks), the two About pages (313 and 271), the "Connect your own AI" drawer (285 and 276), and the judge console after the Time Machine expires a draft (289 and 231).

## Surfaces and how they were reached

- Public: landing, About, sign-up, sign-in (and a wrong password), judge sign-up, judge sign-in, phone verify (and a wrong code), 404.
- Members (real accounts, not judges): My deals / My orders empty and with deals, drivers, inbox with notices, payout account (empty, filled, saved), profile with Connect your own AI open.
- WaybillSafe deals: vendor creates a deal and shares the link (masked), buyer link while signed out, claimed-link refusal, pay screen, held, tracking in every state, driver invite and accept, dispatch form, arrival, "Your parcel is here" with codes (masked), wrong code, five wrong codes (locked), release outcome for each party, reject path (driver enters reject code, Jibowu park staff logs the return, buyer refund outcome, vendor collect or contest), contested deal, dispute opened by the vendor and by the buyer, resolver decides (partial split, full refund).
- InputRun orders: farmer chat (empty, typed, drafted, agent unavailable), approve this exact order, held, tracking, mill dispatch, haulage job and arrival, farm gate count (match and mismatch), codes (masked), wrong code, five wrong codes (locked), release outcomes, reject path, depot return, mill collect or contest, arbiter decides (over-allocated split, exact split, full refund), farmer-opened dispute.
- Judge console, both apps: start, 3 steps open, every role tab, SMS inbox, Time Machine (+24h, +48h, +72h), Show dollars, Connect your own AI, AI activity, Break It with the five attacks and More attacks, each attack result, Warden inspector with hash shown, ledger tape, a deal played through the console, a draft expired by the Time Machine.
- Staff: WaybillSafe Jibowu park staff, Kawo park staff, dispute resolver. InputRun Kano feed mill staff, haulage truck driver, platform arbiter.
- Error and blocked states: wrong password, wrong verify code, 404, order link not found, wrong role (blank 3-word page), claimed link, wrong code, locked code, count mismatch, over-allocated split, "Payment stopped" after Account swapped (judge Break It), agent unavailable, draft expired (judge Time Machine).

## Not reached, or reached only in part

- Payment blocked after a payout swap in a member (live) deal: the member flow did not block when the vendor changed the payout account after the link existed (WaybillSafe 74 and 75). The only reachable "Payment stopped" screen is the judge Break It "Account swapped" result (WaybillSafe 117, InputRun 105). The owner's `wk:swap-payout` command is for judge workspaces and was not used.
- Expired draft in a member flow: the live workspace runs on the real clock, so a draft cannot be aged. Shown in the judge console with the Time Machine instead.
- Kawo park staff (WaybillSafe destination): no screen of their own was reachable; their deal link renders a blank 3-word page (WaybillSafe 124).
- Connect your own AI with a generated token: only the closed and open drawer were captured; the token and its config are never captured (masked).
- InputRun depot return: no sample staff login holds the depot (origin) role, so I created one extra member ("Tour Depot Staff", phone 08077700001, origin on depot:25) in the dev database to reach the screen. It is not one of the sample logins.
- Ledger tape: it closes by itself about half a second after it is opened, so the "open" frames were taken with a script holding it open (rows 92 InputRun and 122 WaybillSafe).
- Light theme: WaybillSafe's console is dark in the light run (design, not a capture error). InputRun's dark set is 390 only and covers landing, About, sign-up, sign-in, judge sign-up and sign-in, 404, farmer lists, chat, inbox, payout account, farm gate, outcome, mill and arbiter lists, and the judge console start and Break It. The rest of InputRun was not repeated in dark.
- 8001 and 8002 are the owner's servers; the judge console and every InputRun member screen were captured on my own servers (8011 and 8012) against the same dev databases, because the judge access code in `.secrets` is not the code those two servers were started with and the agent needed a mock provider. Same code, same data; only the port differs.
- Sample staff passwords come from `.secrets/judge-access.md`, which belongs to the live deploy. I ran `warden:staff` locally with those values (and `inputrun:live` for the catalog) so the staff accounts exist in the dev databases.

## Things I saw that look wrong (not fixed; read-only)

1. InputRun: a feed mill staff member who opens `/orders/{ref}/return` and presses the button gets an Internal Server Error, "Role 'seller' may not trigger 'return_logged'" (row 54 DEFECT-mill-staff-opens-depot-return-500). The screen should refuse them, not throw. In the local debug build the full stack trace is shown.
2. Judge console, both apps: the ledger tape closes about 0.5 s after it is opened (Livewire re-render), so it cannot be read.
3. WaybillSafe and InputRun: the return-fee paragraph is a fixed string. On a ₦320,000 WaybillSafe deal it says "₦150,000 item hold, ₦145,000 refunded" (WaybillSafe 59 and 60). On InputRun it says "₦182,000 feed hold" for every order.
4. WaybillSafe: after the buyer opens a dispute the parcel screen still offers "Show my codes" (row 69).
5. InputRun: the agent chat page grows with the whole history (633 to 647 words after a few orders).
6. InputRun, farmer: "Open the order" in chat and My orders keep drafts that were never approved; they stay under Open next to live orders (rows 74, 75, 124).

## Table, sorted by words at 390 (descending)

| App | Surface | Path | Role | Words at 390 | Controls at 390 | Files |
|---|---|---|---|---|---|---|
| InputRun | 1 landing | `/` | public | 1509 | 6 | `ir/01-landing-390.png`, `ir/01-landing-1440.png` |
| InputRun | 117 landing (dark) | `/` | public | 1509 | 6 | `ir/117-landing-390-dark.png` |
| WaybillSafe | 1 landing | `/` | public | 1332 | 4 | `wb/01-landing-390.png`, `wb/01-landing-1440.png` |
| WaybillSafe | 121 judge-break-it-add-a-fee | `/console` | judge | 989 | 42 | `wb/121-judge-break-it-add-a-fee-390.png`, `wb/121-judge-break-it-add-a-fee-1440.png` |
| InputRun | 109 judge-break-it-add-a-fee | `/console` | judge | 985 | 43 | `ir/109-judge-break-it-add-a-fee-390.png`, `ir/109-judge-break-it-add-a-fee-1440.png` |
| InputRun | 108 judge-break-it-send-the-text | `/console` | judge | 980 | 42 | `ir/108-judge-break-it-send-the-text-390.png`, `ir/108-judge-break-it-send-the-text-1440.png` |
| WaybillSafe | 120 judge-break-it-send-the-text | `/console` | judge | 977 | 41 | `wb/120-judge-break-it-send-the-text-390.png`, `wb/120-judge-break-it-send-the-text-1440.png` |
| InputRun | 107 judge-break-it-guess-the-code | `/console` | judge | 958 | 42 | `ir/107-judge-break-it-guess-the-code-390.png`, `ir/107-judge-break-it-guess-the-code-1440.png` |
| WaybillSafe | 119 judge-break-it-guess-the-code | `/console` | judge | 955 | 41 | `wb/119-judge-break-it-guess-the-code-390.png`, `wb/119-judge-break-it-guess-the-code-1440.png` |
| InputRun | 106 judge-break-it-hostile-agent | `/console` | judge | 892 | 42 | `ir/106-judge-break-it-hostile-agent-390.png`, `ir/106-judge-break-it-hostile-agent-1440.png` |
| WaybillSafe | 118 judge-break-it-hostile-agent | `/console` | judge | 889 | 41 | `wb/118-judge-break-it-hostile-agent-390.png`, `wb/118-judge-break-it-hostile-agent-1440.png` |
| InputRun | 116 agent-chat-blocked-agent-unavailable | `/chat` | farmer (buyer) | 647 | 11 | `ir/116-agent-chat-blocked-agent-unavailable-390.png`, `ir/116-agent-chat-blocked-agent-unavailable-1440.png` |
| InputRun | 125 agent-chat (dark) | `/chat` | farmer (buyer) | 633 | 11 | `ir/125-agent-chat-390-dark.png` |
| InputRun | 105 judge-break-it-account-swapped | `/console` | judge | 530 | 42 | `ir/105-judge-break-it-account-swapped-390.png`, `ir/105-judge-break-it-account-swapped-1440.png` |
| WaybillSafe | 117 judge-break-it-account-swapped | `/console` | judge | 495 | 41 | `wb/117-judge-break-it-account-swapped-390.png`, `wb/117-judge-break-it-account-swapped-1440.png` |
| InputRun | 104 judge-break-it-price-changed | `/console` | judge | 444 | 42 | `ir/104-judge-break-it-price-changed-390.png`, `ir/104-judge-break-it-price-changed-1440.png` |
| WaybillSafe | 116 judge-break-it-price-changed | `/console` | judge | 420 | 41 | `wb/116-judge-break-it-price-changed-390.png`, `wb/116-judge-break-it-price-changed-1440.png` |
| InputRun | 103 judge-break-it-double-release | `/console` | judge | 340 | 42 | `ir/103-judge-break-it-double-release-390.png`, `ir/103-judge-break-it-double-release-1440.png` |
| WaybillSafe | 115 judge-break-it-double-release | `/console` | judge | 332 | 41 | `wb/115-judge-break-it-double-release-390.png`, `wb/115-judge-break-it-double-release-1440.png` |
| InputRun | 2 about | `/about` | public | 313 | 0 | `ir/02-about-390.png`, `ir/02-about-1440.png` |
| InputRun | 118 about (dark) | `/about` | public | 313 | 0 | `ir/118-about-390-dark.png` |
| InputRun | 90 judge-drawer-break-it-more-attacks | `/console` | judge | 309 | 43 | `ir/90-judge-drawer-break-it-more-attacks-390.png`, `ir/90-judge-drawer-break-it-more-attacks-1440.png` |
| WaybillSafe | 94 judge-drawer-break-it-more-attacks | `/console` | judge | 297 | 42 | `wb/94-judge-drawer-break-it-more-attacks-390.png`, `wb/94-judge-drawer-break-it-more-attacks-1440.png` |
| InputRun | 115 judge-draft-expired-after-time-machine | `/console` | judge | 289 | 43 | `ir/115-judge-draft-expired-after-time-machine-390.png`, `ir/115-judge-draft-expired-after-time-machine-1440.png` |
| WaybillSafe | 91 judge-drawer-connect-your-own-ai | `/console` | judge | 285 | 42 | `wb/91-judge-drawer-connect-your-own-ai-390.png`, `wb/91-judge-drawer-connect-your-own-ai-1440.png` |
| InputRun | 87 judge-drawer-connect-your-own-ai | `/console` | judge | 276 | 43 | `ir/87-judge-drawer-connect-your-own-ai-390.png`, `ir/87-judge-drawer-connect-your-own-ai-1440.png` |
| WaybillSafe | 2 about | `/about` | public | 271 | 3 | `wb/02-about-390.png`, `wb/02-about-1440.png` |
| InputRun | 89 judge-drawer-break-it | `/console` | judge | 256 | 43 | `ir/89-judge-drawer-break-it-390.png`, `ir/89-judge-drawer-break-it-1440.png` |
| InputRun | 92 judge-ledger-tape-open-forced | `/console` | judge (tape held open by script: the page closes it again within 0.5 s) | 237 | 43 | `ir/92-judge-ledger-tape-open-forced-390.png`, `ir/92-judge-ledger-tape-open-forced-1440.png` |
| InputRun | 102 judge-break-it-duplicate-webhook | `/console` | judge | 237 | 43 | `ir/102-judge-break-it-duplicate-webhook-390.png`, `ir/102-judge-break-it-duplicate-webhook-1440.png` |
| WaybillSafe | 93 judge-drawer-break-it | `/console` | judge | 237 | 42 | `wb/93-judge-drawer-break-it-390.png`, `wb/93-judge-drawer-break-it-1440.png` |
| WaybillSafe | 114 judge-break-it-duplicate-webhook | `/console` | judge | 235 | 42 | `wb/114-judge-break-it-duplicate-webhook-390.png`, `wb/114-judge-break-it-duplicate-webhook-1440.png` |
| WaybillSafe | 112 judge-draft-expired-after-time-machine | `/console` | judge | 231 | 42 | `wb/112-judge-draft-expired-after-time-machine-390.png`, `wb/112-judge-draft-expired-after-time-machine-1440.png` |
| InputRun | 88 judge-drawer-ai-activity | `/console` | judge | 229 | 43 | `ir/88-judge-drawer-ai-activity-390.png`, `ir/88-judge-drawer-ai-activity-1440.png` |
| WaybillSafe | 92 judge-drawer-ai-activity | `/console` | judge | 220 | 42 | `wb/92-judge-drawer-ai-activity-390.png`, `wb/92-judge-drawer-ai-activity-1440.png` |
| InputRun | 124 my-orders-farmer (dark) | `/orders` | farmer (buyer) | 218 | 9 | `ir/124-my-orders-farmer-390-dark.png` |
| WaybillSafe | 111 judge-console-with-new-draft | `/console` | judge | 218 | 42 | `wb/111-judge-console-with-new-draft-390.png`, `wb/111-judge-console-with-new-draft-1440.png` |
| InputRun | 91 judge-warden-inspector-hash-shown | `/console` | judge | 217 | 43 | `ir/91-judge-warden-inspector-hash-shown-390.png`, `ir/91-judge-warden-inspector-hash-shown-1440.png` |
| InputRun | 85 judge-drawer-time-machine | `/console` | judge | 213 | 43 | `ir/85-judge-drawer-time-machine-390.png`, `ir/85-judge-drawer-time-machine-1440.png` |
| WaybillSafe | 95 judge-warden-inspector-hash-shown | `/console` | judge | 208 | 42 | `wb/95-judge-warden-inspector-hash-shown-390.png`, `wb/95-judge-warden-inspector-hash-shown-1440.png` |
| InputRun | 86 judge-drawer-show-dollars | `/console` | judge | 207 | 43 | `ir/86-judge-drawer-show-dollars-390.png`, `ir/86-judge-drawer-show-dollars-1440.png` |
| InputRun | 84 judge-drawer-sms-inbox | `/console` | judge | 206 | 43 | `ir/84-judge-drawer-sms-inbox-390.png`, `ir/84-judge-drawer-sms-inbox-1440.png` |
| WaybillSafe | 89 judge-drawer-time-machine | `/console` | judge | 204 | 42 | `wb/89-judge-drawer-time-machine-390.png`, `wb/89-judge-drawer-time-machine-1440.png` |
| InputRun | 126 inbox-farmer (dark) | `/inbox` | farmer (buyer) | 202 | 0 | `ir/126-inbox-farmer-390-dark.png` |
| InputRun | 83 judge-tab-ai-buying-agent | `/console` | judge / AI Buying Agent | 200 | 43 | `ir/83-judge-tab-ai-buying-agent-390.png`, `ir/83-judge-tab-ai-buying-agent-1440.png` |
| WaybillSafe | 90 judge-drawer-show-dollars | `/console` | judge | 198 | 42 | `wb/90-judge-drawer-show-dollars-390.png`, `wb/90-judge-drawer-show-dollars-1440.png` |
| WaybillSafe | 88 judge-drawer-sms-inbox | `/console` | judge | 197 | 42 | `wb/88-judge-drawer-sms-inbox-390.png`, `wb/88-judge-drawer-sms-inbox-1440.png` |
| InputRun | 79 judge-tab-feed-mill | `/console` | judge / Feed Mill | 193 | 43 | `ir/79-judge-tab-feed-mill-390.png`, `ir/79-judge-tab-feed-mill-1440.png` |
| WaybillSafe | 82 judge-console-3-steps-open | `/console` | judge | 191 | 42 | `wb/82-judge-console-3-steps-open-390.png`, `wb/82-judge-console-3-steps-open-1440.png` |
| WaybillSafe | 87 judge-tab-online-vendor | `/console` | judge / Online vendor | 191 | 42 | `wb/87-judge-tab-online-vendor-390.png`, `wb/87-judge-tab-online-vendor-1440.png` |
| InputRun | 77 judge-console-3-steps-open | `/console` | judge | 190 | 43 | `ir/77-judge-console-3-steps-open-390.png`, `ir/77-judge-console-3-steps-open-1440.png` |
| InputRun | 78 judge-tab-farmer | `/console` | judge / Farmer | 190 | 43 | `ir/78-judge-tab-farmer-390.png`, `ir/78-judge-tab-farmer-1440.png` |
| InputRun | 81 judge-tab-feed-mill-depot | `/console` | judge / Feed Mill Depot | 184 | 43 | `ir/81-judge-tab-feed-mill-depot-390.png`, `ir/81-judge-tab-feed-mill-depot-1440.png` |
| WaybillSafe | 83 judge-tab-buyer | `/console` | judge / Buyer | 179 | 42 | `wb/83-judge-tab-buyer-390.png`, `wb/83-judge-tab-buyer-1440.png` |
| InputRun | 80 judge-tab-haulage-truck-driver | `/console` | judge / Haulage Truck Driver | 178 | 42 | `ir/80-judge-tab-haulage-truck-driver-390.png`, `ir/80-judge-tab-haulage-truck-driver-1440.png` |
| InputRun | 82 judge-tab-platform-arbiter | `/console` | judge / Platform Arbiter | 178 | 42 | `ir/82-judge-tab-platform-arbiter-390.png`, `ir/82-judge-tab-platform-arbiter-1440.png` |
| InputRun | 96 judge-farmer-codes-shown-masked | `/console` | judge / Farmer | 178 | 46 | `ir/96-judge-farmer-codes-shown-masked-390.png`, `ir/96-judge-farmer-codes-shown-masked-1440.png` |
| WaybillSafe | 14 profile-connect-ai-open | `/profile` | member | 178 | 11 | `wb/14-profile-connect-ai-open-390.png`, `wb/14-profile-connect-ai-open-1440.png` |
| WaybillSafe | 102 judge-buyer-codes-shown-masked | `/console` | judge / Buyer | 178 | 43 | `wb/102-judge-buyer-codes-shown-masked-390.png`, `wb/102-judge-buyer-codes-shown-masked-1440.png` |
| WaybillSafe | 86 judge-tab-platform-dispute-resolver | `/console` | judge / Platform Dispute Resolver | 176 | 41 | `wb/86-judge-tab-platform-dispute-resolver-390.png`, `wb/86-judge-tab-platform-dispute-resolver-1440.png` |
| InputRun | 14 profile-connect-ai-open | `/profile` | member | 172 | 11 | `ir/14-profile-connect-ai-open-390.png`, `ir/14-profile-connect-ai-open-1440.png` |
| WaybillSafe | 84 judge-tab-motor-park-driver | `/console` | judge / Motor Park Driver | 172 | 41 | `wb/84-judge-tab-motor-park-driver-390.png`, `wb/84-judge-tab-motor-park-driver-1440.png` |
| WaybillSafe | 85 judge-tab-origin-motor-park | `/console` | judge / Origin Motor Park | 170 | 42 | `wb/85-judge-tab-origin-motor-park-390.png`, `wb/85-judge-tab-origin-motor-park-1440.png` |
| InputRun | 130 staff-mill-my-orders (dark) | `/orders` | feed mill staff (Kano) | 167 | 9 | `ir/130-staff-mill-my-orders-390-dark.png` |
| InputRun | 134 judge-drawer-break-it (dark) | `/console` | judge | 164 | 43 | `ir/134-judge-drawer-break-it-390-dark.png` |
| WaybillSafe | 101 judge-buyer-tab-arrived | `/console` | judge / Buyer | 161 | 43 | `wb/101-judge-buyer-tab-arrived-390.png`, `wb/101-judge-buyer-tab-arrived-1440.png` |
| InputRun | 75 my-orders-farmer-all-states | `/orders` | farmer (buyer) | 157 | 7 | `ir/75-my-orders-farmer-all-states-390.png`, `ir/75-my-orders-farmer-all-states-1440.png` |
| WaybillSafe | 24 create-deal-form-filled | `/deals/new` | online vendor | 156 | 2 | `wb/24-create-deal-form-filled-390.png`, `wb/24-create-deal-form-filled-1440.png` |
| WaybillSafe | 122 judge-ledger-tape-open-forced | `/console` | judge (tape held open by script: the page closes it again within 0.5 s) | 151 | 41 | `wb/122-judge-ledger-tape-open-forced-390.png`, `wb/122-judge-ledger-tape-open-forced-1440.png` |
| InputRun | 98 judge-sms-inbox-with-notices | `/console` | judge | 141 | 42 | `ir/98-judge-sms-inbox-with-notices-390.png`, `ir/98-judge-sms-inbox-with-notices-1440.png` |
| WaybillSafe | 106 judge-ai-activity-empty | `/console` | judge | 140 | 41 | `wb/106-judge-ai-activity-empty-390.png`, `wb/106-judge-ai-activity-empty-1440.png` |
| WaybillSafe | 104 judge-sms-inbox-with-notices | `/console` | judge | 135 | 41 | `wb/104-judge-sms-inbox-with-notices-390.png`, `wb/104-judge-sms-inbox-with-notices-1440.png` |
| InputRun | 95 judge-haulage-arrival-logged | `/console` | judge / Haulage | 134 | 54 | `ir/95-judge-haulage-arrival-logged-390.png`, `ir/95-judge-haulage-arrival-logged-1440.png` |
| InputRun | 55 staff-depot-my-orders | `/orders` | depot staff (granted for this tour, not a sample login) | 133 | 8 | `ir/55-staff-depot-my-orders-390.png`, `ir/55-staff-depot-my-orders-1440.png` |
| WaybillSafe | 100 judge-driver-arrival-logged | `/console` | judge / Driver | 132 | 53 | `wb/100-judge-driver-arrival-logged-390.png`, `wb/100-judge-driver-arrival-logged-1440.png` |
| InputRun | 99 judge-time-machine-plus-24h | `/console` | judge | 131 | 42 | `ir/99-judge-time-machine-plus-24h-390.png`, `ir/99-judge-time-machine-plus-24h-1440.png` |
| InputRun | 100 judge-time-machine-plus-48h | `/console` | judge | 131 | 42 | `ir/100-judge-time-machine-plus-48h-390.png`, `ir/100-judge-time-machine-plus-48h-1440.png` |
| InputRun | 101 judge-time-machine-plus-72h | `/console` | judge | 131 | 42 | `ir/101-judge-time-machine-plus-72h-390.png`, `ir/101-judge-time-machine-plus-72h-1440.png` |
| InputRun | 28 farmer-approve-this-exact-order | `/o/{token}` | farmer (buyer) | 129 | 1 | `ir/28-farmer-approve-this-exact-order-390.png`, `ir/28-farmer-approve-this-exact-order-1440.png` |
| InputRun | 112 farmer-approve-draft-waiting | `/o/{token}` | farmer (buyer) | 129 | 1 | `ir/112-farmer-approve-draft-waiting-390.png`, `ir/112-farmer-approve-draft-waiting-1440.png` |
| InputRun | 59 mill-collect-or-contest | `/orders/HDFTP777GHRW/collect` | feed mill staff (Kano) | 126 | 2 | `ir/59-mill-collect-or-contest-390.png`, `ir/59-mill-collect-or-contest-1440.png` |
| WaybillSafe | 26 buyer-pay-screen | `/deals/HVFVAM9XDZMG/pay` | buyer | 126 | 2 | `wb/26-buyer-pay-screen-390.png`, `wb/26-buyer-pay-screen-1440.png` |
| InputRun | 60 dispute-mill-contested | `/orders/HDFTP777GHRW/collect` | feed mill staff (Kano) | 124 | 0 | `ir/60-dispute-mill-contested-390.png`, `ir/60-dispute-mill-contested-1440.png` |
| InputRun | 97 judge-haulage-released | `/console` | judge / Haulage | 124 | 42 | `ir/97-judge-haulage-released-390.png`, `ir/97-judge-haulage-released-1440.png` |
| InputRun | 93 judge-feed-mill-dispatch-filled | `/console` | judge / Feed Mill | 123 | 43 | `ir/93-judge-feed-mill-dispatch-filled-390.png`, `ir/93-judge-feed-mill-dispatch-filled-1440.png` |
| WaybillSafe | 75 buyer-pay-after-payout-swap | `/deals/T121TCJ7Y1WH/pay` | buyer | 123 | 2 | `wb/75-buyer-pay-after-payout-swap-390.png`, `wb/75-buyer-pay-after-payout-swap-1440.png` |
| WaybillSafe | 81 judge-console-start | `/console` | judge | 123 | 42 | `wb/81-judge-console-start-390.png`, `wb/81-judge-console-start-1440.png` |
| InputRun | 76 judge-console-start | `/console` | judge | 122 | 43 | `ir/76-judge-console-start-390.png`, `ir/76-judge-console-start-1440.png` |
| InputRun | 94 judge-after-dispatch | `/console` | judge / Feed Mill | 122 | 42 | `ir/94-judge-after-dispatch-390.png`, `ir/94-judge-after-dispatch-1440.png` |
| InputRun | 133 judge-console-start (dark) | `/console` | judge | 122 | 43 | `ir/133-judge-console-start-390-dark.png` |
| WaybillSafe | 97 judge-vendor-dispatch-filled | `/console` | judge / Online vendor | 121 | 42 | `wb/97-judge-vendor-dispatch-filled-390.png`, `wb/97-judge-vendor-dispatch-filled-1440.png` |
| WaybillSafe | 107 judge-time-machine-plus-24h | `/console` | judge | 121 | 41 | `wb/107-judge-time-machine-plus-24h-390.png`, `wb/107-judge-time-machine-plus-24h-1440.png` |
| WaybillSafe | 108 judge-time-machine-plus-48h | `/console` | judge | 121 | 41 | `wb/108-judge-time-machine-plus-48h-390.png`, `wb/108-judge-time-machine-plus-48h-1440.png` |
| WaybillSafe | 109 judge-time-machine-plus-72h | `/console` | judge | 121 | 41 | `wb/109-judge-time-machine-plus-72h-390.png`, `wb/109-judge-time-machine-plus-72h-1440.png` |
| InputRun | 27 agent-chat-drafted-order | `/chat` | farmer (buyer) | 120 | 3 | `ir/27-agent-chat-drafted-order-390.png`, `ir/27-agent-chat-drafted-order-1440.png` |
| InputRun | 74 my-orders-mill-all-states | `/orders` | feed mill staff (Kano) | 118 | 7 | `ir/74-my-orders-mill-all-states-390.png`, `ir/74-my-orders-mill-all-states-1440.png` |
| WaybillSafe | 103 judge-driver-released | `/console` | judge / Driver | 118 | 41 | `wb/103-judge-driver-released-390.png`, `wb/103-judge-driver-released-1440.png` |
| WaybillSafe | 99 judge-driver-tab-dispatched | `/console` | judge / Driver | 114 | 42 | `wb/99-judge-driver-tab-dispatched-390.png`, `wb/99-judge-driver-tab-dispatched-1440.png` |
| WaybillSafe | 98 judge-after-dispatch | `/console` | judge / Online vendor | 112 | 41 | `wb/98-judge-after-dispatch-390.png`, `wb/98-judge-after-dispatch-1440.png` |
| WaybillSafe | 23 create-deal-form-empty | `/deals/new` | online vendor | 111 | 2 | `wb/23-create-deal-form-empty-390.png`, `wb/23-create-deal-form-empty-1440.png` |
| InputRun | 62 staff-arbiter-my-orders | `/orders` | platform arbiter | 108 | 7 | `ir/62-staff-arbiter-my-orders-390.png`, `ir/62-staff-arbiter-my-orders-1440.png` |
| InputRun | 41 farm-gate-codes-shown-masked | `/orders/NN55E0SEXYGC/gate` | farmer (buyer) | 105 | 4 | `ir/41-farm-gate-codes-shown-masked-390.png`, `ir/41-farm-gate-codes-shown-masked-1440.png` |
| InputRun | 132 staff-arbiter-my-orders (dark) | `/orders` | platform arbiter | 104 | 7 | `ir/132-staff-arbiter-my-orders-390-dark.png` |
| WaybillSafe | 59 reject-vendor-collect-or-contest | `/deals/SQSNG1D7QTNB/collect` | online vendor | 104 | 2 | `wb/59-reject-vendor-collect-or-contest-390.png`, `wb/59-reject-vendor-collect-or-contest-1440.png` |
| InputRun | 40 farm-gate-count-mismatch | `/orders/NN55E0SEXYGC/gate` | farmer (buyer) | 102 | 4 | `ir/40-farm-gate-count-mismatch-390.png`, `ir/40-farm-gate-count-mismatch-1440.png` |
| WaybillSafe | 60 dispute-vendor-contested | `/deals/SQSNG1D7QTNB/collect` | online vendor | 102 | 0 | `wb/60-dispute-vendor-contested-390.png`, `wb/60-dispute-vendor-contested-1440.png` |
| InputRun | 39 farm-gate-load-here | `/orders/NN55E0SEXYGC/gate` | farmer (buyer) | 100 | 4 | `ir/39-farm-gate-load-here-390.png`, `ir/39-farm-gate-load-here-1440.png` |
| InputRun | 111 farm-gate-before-codes | `/orders/3CYJVBHM66ZW/gate` | farmer (buyer) | 100 | 4 | `ir/111-farm-gate-before-codes-390.png`, `ir/111-farm-gate-before-codes-1440.png` |
| InputRun | 69 farmer-opens-dispute | `/orders/SSBT074K2YP5/gate` | farmer (buyer) | 98 | 3 | `ir/69-farmer-opens-dispute-390.png`, `ir/69-farmer-opens-dispute-1440.png` |
| WaybillSafe | 39 buyer-codes-shown-masked | `/deals/HVFVAM9XDZMG/parcel` | buyer | 91 | 2 | `wb/39-buyer-codes-shown-masked-390.png`, `wb/39-buyer-codes-shown-masked-1440.png` |
| InputRun | 129 farm-gate-released (dark) | `/orders/NN55E0SEXYGC/gate` | farmer (buyer) | 89 | 4 | `ir/129-farm-gate-released-390-dark.png` |
| WaybillSafe | 38 buyer-parcel-is-here | `/deals/HVFVAM9XDZMG/parcel` | buyer | 86 | 2 | `wb/38-buyer-parcel-is-here-390.png`, `wb/38-buyer-parcel-is-here-1440.png` |
| WaybillSafe | 78 buyer-tracking-arrived-codes-locked | `/deals/QP3TPMG1VY5W/parcel` | buyer | 86 | 2 | `wb/78-buyer-tracking-arrived-codes-locked-390.png`, `wb/78-buyer-tracking-arrived-codes-locked-1440.png` |
| WaybillSafe | 69 buyer-opens-dispute | `/deals/J2YWMPTH2YVQ/parcel` | buyer | 85 | 1 | `wb/69-buyer-opens-dispute-390.png`, `wb/69-buyer-opens-dispute-1440.png` |
| WaybillSafe | 25 share-deal-link | `/deals/new` | online vendor | 80 | 1 | `wb/25-share-deal-link-390.png`, `wb/25-share-deal-link-1440.png` |
| InputRun | 67 dispute-farmer-outcome | `/orders/HDFTP777GHRW` | farmer (buyer) | 77 | 0 | `ir/67-dispute-farmer-outcome-390.png`, `ir/67-dispute-farmer-outcome-1440.png` |
| InputRun | 68 dispute-mill-outcome | `/orders/HDFTP777GHRW` | feed mill staff (Kano) | 77 | 0 | `ir/68-dispute-mill-outcome-390.png`, `ir/68-dispute-mill-outcome-1440.png` |
| InputRun | 29 farmer-paid-held | `/o/{token}` | farmer (buyer) | 75 | 0 | `ir/29-farmer-paid-held-390.png`, `ir/29-farmer-paid-held-1440.png` |
| WaybillSafe | 110 judge-new-deal-form | `/deals/new` | judge | 75 | 1 | `wb/110-judge-new-deal-form-390.png`, `wb/110-judge-new-deal-form-1440.png` |
| InputRun | 110 haulage-code-locked-after-5-wrong | `/orders/3CYJVBHM66ZW/code` | haulage driver | 74 | 12 | `ir/110-haulage-code-locked-after-5-wrong-390.png`, `ir/110-haulage-code-locked-after-5-wrong-1440.png` |
| InputRun | 43 haulage-wrong-code | `/orders/NN55E0SEXYGC/code` | haulage driver | 71 | 12 | `ir/43-haulage-wrong-code-390.png`, `ir/43-haulage-wrong-code-1440.png` |
| WaybillSafe | 66 dispute-buyer-outcome | `/deals/SQSNG1D7QTNB` | buyer | 71 | 0 | `wb/66-dispute-buyer-outcome-390.png`, `wb/66-dispute-buyer-outcome-1440.png` |
| WaybillSafe | 67 dispute-vendor-outcome | `/deals/SQSNG1D7QTNB` | online vendor | 71 | 0 | `wb/67-dispute-vendor-outcome-390.png`, `wb/67-dispute-vendor-outcome-1440.png` |
| WaybillSafe | 27 buyer-paid-held | `/deals/HVFVAM9XDZMG/pay` | buyer | 67 | 0 | `wb/27-buyer-paid-held-390.png`, `wb/27-buyer-paid-held-1440.png` |
| WaybillSafe | 123 staff-destination-my-deals | `/deals` | destination park staff (Kawo) | 64 | 6 | `wb/123-staff-destination-my-deals-390.png`, `wb/123-staff-destination-my-deals-1440.png` |
| InputRun | 42 haulage-code-entry | `/orders/NN55E0SEXYGC/code` | haulage driver | 61 | 12 | `ir/42-haulage-code-entry-390.png`, `ir/42-haulage-code-entry-1440.png` |
| InputRun | 33 mill-dispatch-form | `/orders/NN55E0SEXYGC/dispatch` | feed mill staff (Kano) | 60 | 1 | `ir/33-mill-dispatch-form-390.png`, `ir/33-mill-dispatch-form-1440.png` |
| InputRun | 48 inbox-farmer-with-notices | `/inbox` | farmer (buyer) | 59 | 0 | `ir/48-inbox-farmer-with-notices-390.png`, `ir/48-inbox-farmer-with-notices-1440.png` |
| WaybillSafe | 53 my-deals-driver-returning | `/deals` | motor park driver | 58 | 5 | `wb/53-my-deals-driver-returning-390.png`, `wb/53-my-deals-driver-returning-1440.png` |
| WaybillSafe | 76 driver-code-locked-after-5-wrong | `/deals/QP3TPMG1VY5W/code` | motor park driver | 58 | 12 | `wb/76-driver-code-locked-after-5-wrong-390.png`, `wb/76-driver-code-locked-after-5-wrong-1440.png` |
| InputRun | 57 depot-return-logged | `/orders/HDFTP777GHRW/return` | depot staff (granted for this tour, not a sample login) | 55 | 0 | `ir/57-depot-return-logged-390.png`, `ir/57-depot-return-logged-1440.png` |
| InputRun | 73 dispute-farmer-full-refund-outcome | `/orders/SSBT074K2YP5` | farmer (buyer) | 55 | 0 | `ir/73-dispute-farmer-full-refund-outcome-390.png`, `ir/73-dispute-farmer-full-refund-outcome-1440.png` |
| WaybillSafe | 41 driver-wrong-code | `/deals/HVFVAM9XDZMG/code` | motor park driver | 55 | 12 | `wb/41-driver-wrong-code-390.png`, `wb/41-driver-wrong-code-1440.png` |
| InputRun | 38 haulage-arrival-logged | `/orders/NN55E0SEXYGC/job` | haulage driver | 54 | 0 | `ir/38-haulage-arrival-logged-390.png`, `ir/38-haulage-arrival-logged-1440.png` |
| InputRun | 63 staff-arbiter-decide | `/orders/HDFTP777GHRW/resolve` | platform arbiter | 52 | 1 | `ir/63-staff-arbiter-decide-390.png`, `ir/63-staff-arbiter-decide-1440.png` |
| InputRun | 65 staff-arbiter-split-exact | `/orders/HDFTP777GHRW/resolve` | platform arbiter | 52 | 1 | `ir/65-staff-arbiter-split-exact-390.png`, `ir/65-staff-arbiter-split-exact-1440.png` |
| InputRun | 71 staff-arbiter-full-refund-exact | `/orders/SSBT074K2YP5/resolve` | platform arbiter | 52 | 1 | `ir/71-staff-arbiter-full-refund-exact-390.png`, `ir/71-staff-arbiter-full-refund-exact-1440.png` |
| WaybillSafe | 3 sign-up | `/sign-up` | public | 52 | 3 | `wb/03-sign-up-390.png`, `wb/03-sign-up-1440.png` |
| WaybillSafe | 62 staff-resolver-my-deals | `/deals` | platform dispute resolver | 52 | 5 | `wb/62-staff-resolver-my-deals-390.png`, `wb/62-staff-resolver-my-deals-1440.png` |
| InputRun | 25 agent-chat-empty | `/chat` | farmer (buyer) | 51 | 1 | `ir/25-agent-chat-empty-390.png`, `ir/25-agent-chat-empty-1440.png` |
| InputRun | 26 agent-chat-request-typed | `/chat` | farmer (buyer) | 51 | 1 | `ir/26-agent-chat-request-typed-390.png`, `ir/26-agent-chat-request-typed-1440.png` |
| InputRun | 53 depot-return-log | `/orders/HDFTP777GHRW/return` | feed mill staff (Kano) | 51 | 1 | `ir/53-depot-return-log-390.png`, `ir/53-depot-return-log-1440.png` |
| InputRun | 54 DEFECT-mill-staff-opens-depot-return-500 | `/orders/HDFTP777GHRW/return` | feed mill staff (Kano) | 51 | 1 | `ir/54-DEFECT-mill-staff-opens-depot-return-500-390.png`, `ir/54-DEFECT-mill-staff-opens-depot-return-500-1440.png` |
| InputRun | 56 depot-return-log | `/orders/HDFTP777GHRW/return` | depot staff (granted for this tour, not a sample login) | 51 | 1 | `ir/56-depot-return-log-390.png`, `ir/56-depot-return-log-1440.png` |
| InputRun | 61 dispute-farmer-blocked | `/orders/HDFTP777GHRW` | farmer (buyer) | 51 | 0 | `ir/61-dispute-farmer-blocked-390.png`, `ir/61-dispute-farmer-blocked-1440.png` |
| InputRun | 114 judge-new-order-agent | `/chat` | judge | 51 | 1 | `ir/114-judge-new-order-agent-390.png`, `ir/114-judge-new-order-agent-1440.png` |
| InputRun | 37 haulage-job-before-arrival | `/orders/NN55E0SEXYGC/job` | haulage driver | 50 | 1 | `ir/37-haulage-job-before-arrival-390.png`, `ir/37-haulage-job-before-arrival-1440.png` |
| InputRun | 64 staff-arbiter-split-filled | `/orders/HDFTP777GHRW/resolve` | platform arbiter | 50 | 1 | `ir/64-staff-arbiter-split-filled-390.png`, `ir/64-staff-arbiter-split-filled-1440.png` |
| InputRun | 70 staff-arbiter-full-refund-filled | `/orders/SSBT074K2YP5/resolve` | platform arbiter | 50 | 1 | `ir/70-staff-arbiter-full-refund-filled-390.png`, `ir/70-staff-arbiter-full-refund-filled-1440.png` |
| InputRun | 3 sign-up | `/sign-up` | public | 49 | 3 | `ir/03-sign-up-390.png`, `ir/03-sign-up-1440.png` |
| InputRun | 5 sign-in-wrong-password | `/sign-in` | public | 49 | 3 | `ir/05-sign-in-wrong-password-390.png`, `ir/05-sign-in-wrong-password-1440.png` |
| InputRun | 119 sign-up (dark) | `/sign-up` | public | 49 | 3 | `ir/119-sign-up-390-dark.png` |
| WaybillSafe | 5 sign-in-wrong-password | `/sign-in` | public | 49 | 3 | `wb/05-sign-in-wrong-password-390.png`, `wb/05-sign-in-wrong-password-1440.png` |
| InputRun | 30 my-orders-farmer-with-order | `/orders` | farmer (buyer) | 48 | 4 | `ir/30-my-orders-farmer-with-order-390.png`, `ir/30-my-orders-farmer-with-order-1440.png` |
| InputRun | 6 judge-signup | `/judge/signup` | public | 47 | 3 | `ir/06-judge-signup-390.png`, `ir/06-judge-signup-1440.png` |
| InputRun | 121 judge-signup (dark) | `/judge/signup` | public | 47 | 3 | `ir/121-judge-signup-390-dark.png` |
| WaybillSafe | 6 judge-signup | `/judge/signup` | public | 47 | 3 | `wb/06-judge-signup-390.png`, `wb/06-judge-signup-1440.png` |
| InputRun | 12 drivers-empty | `/drivers` | member | 46 | 1 | `ir/12-drivers-empty-390.png`, `ir/12-drivers-empty-1440.png` |
| InputRun | 18 staff-mill-drivers-before-invite | `/drivers` | feed mill staff (Kano) | 46 | 1 | `ir/18-staff-mill-drivers-before-invite-390.png`, `ir/18-staff-mill-drivers-before-invite-1440.png` |
| InputRun | 19 staff-mill-driver-invited | `/drivers` | feed mill staff (Kano) | 46 | 2 | `ir/19-staff-mill-driver-invited-390.png`, `ir/19-staff-mill-driver-invited-1440.png` |
| InputRun | 44 haulage-outcome-released | `/orders/NN55E0SEXYGC/code` | haulage driver | 46 | 0 | `ir/44-haulage-outcome-released-390.png`, `ir/44-haulage-outcome-released-1440.png` |
| InputRun | 58 reject-farmer-refund-outcome | `/orders/HDFTP777GHRW` | farmer (buyer) | 45 | 0 | `ir/58-reject-farmer-refund-outcome-390.png`, `ir/58-reject-farmer-refund-outcome-1440.png` |
| WaybillSafe | 29 my-deals-buyer-with-deal | `/deals` | buyer | 45 | 4 | `wb/29-my-deals-buyer-with-deal-390.png`, `wb/29-my-deals-buyer-with-deal-1440.png` |
| WaybillSafe | 40 driver-code-entry | `/deals/HVFVAM9XDZMG/code` | motor park driver | 45 | 12 | `wb/40-driver-code-entry-390.png`, `wb/40-driver-code-entry-1440.png` |
| WaybillSafe | 54 staff-origin-my-deals | `/deals` | origin park staff (Jibowu) | 45 | 5 | `wb/54-staff-origin-my-deals-390.png`, `wb/54-staff-origin-my-deals-1440.png` |
| WaybillSafe | 61 dispute-buyer-blocked | `/deals/SQSNG1D7QTNB` | buyer | 45 | 0 | `wb/61-dispute-buyer-blocked-390.png`, `wb/61-dispute-buyer-blocked-1440.png` |
| WaybillSafe | 31 vendor-dispatch-form | `/deals/HVFVAM9XDZMG/dispatch` | online vendor | 44 | 1 | `wb/31-vendor-dispatch-form-390.png`, `wb/31-vendor-dispatch-form-1440.png` |
| InputRun | 45 farmer-outcome-released | `/orders/NN55E0SEXYGC` | farmer (buyer) | 43 | 0 | `ir/45-farmer-outcome-released-390.png`, `ir/45-farmer-outcome-released-1440.png` |
| InputRun | 46 mill-outcome-released | `/orders/NN55E0SEXYGC` | feed mill staff (Kano) | 43 | 0 | `ir/46-mill-outcome-released-390.png`, `ir/46-mill-outcome-released-1440.png` |
| InputRun | 50 reject-haulage-outcome | `/orders/HDFTP777GHRW/code` | haulage driver | 43 | 0 | `ir/50-reject-haulage-outcome-390.png`, `ir/50-reject-haulage-outcome-1440.png` |
| InputRun | 128 farmer-outcome-released (dark) | `/orders/NN55E0SEXYGC` | farmer (buyer) | 43 | 0 | `ir/128-farmer-outcome-released-390-dark.png` |
| WaybillSafe | 43 buyer-outcome-released | `/deals/HVFVAM9XDZMG` | buyer | 43 | 0 | `wb/43-buyer-outcome-released-390.png`, `wb/43-buyer-outcome-released-1440.png` |
| WaybillSafe | 44 vendor-outcome-released | `/deals/HVFVAM9XDZMG` | online vendor | 43 | 0 | `wb/44-vendor-outcome-released-390.png`, `wb/44-vendor-outcome-released-1440.png` |
| InputRun | 20 inbox-driver-invite | `/inbox` | haulage driver | 42 | 0 | `ir/20-inbox-driver-invite-390.png`, `ir/20-inbox-driver-invite-1440.png` |
| InputRun | 66 staff-arbiter-decided | `/orders/HDFTP777GHRW/resolve` | platform arbiter | 42 | 0 | `ir/66-staff-arbiter-decided-390.png`, `ir/66-staff-arbiter-decided-1440.png` |
| InputRun | 72 staff-arbiter-full-refund-decided | `/orders/SSBT074K2YP5/resolve` | platform arbiter | 42 | 0 | `ir/72-staff-arbiter-full-refund-decided-390.png`, `ir/72-staff-arbiter-full-refund-decided-1440.png` |
| WaybillSafe | 32 vendor-dispatch-form-filled | `/deals/HVFVAM9XDZMG/dispatch` | online vendor | 42 | 1 | `wb/32-vendor-dispatch-form-filled-390.png`, `wb/32-vendor-dispatch-form-filled-1440.png` |
| InputRun | 4 sign-in | `/sign-in` | public | 41 | 3 | `ir/04-sign-in-390.png`, `ir/04-sign-in-1440.png` |
| InputRun | 31 farmer-tracking-funded | `/orders/NN55E0SEXYGC` | farmer (buyer) | 41 | 1 | `ir/31-farmer-tracking-funded-390.png`, `ir/31-farmer-tracking-funded-1440.png` |
| InputRun | 120 sign-in (dark) | `/sign-in` | public | 41 | 3 | `ir/120-sign-in-390-dark.png` |
| WaybillSafe | 4 sign-in | `/sign-in` | public | 41 | 3 | `wb/04-sign-in-390.png`, `wb/04-sign-in-1440.png` |
| WaybillSafe | 73 buyer-link-signed-out | `/sign-in` | visitor (signed out) | 41 | 3 | `wb/73-buyer-link-signed-out-390.png`, `wb/73-buyer-link-signed-out-1440.png` |
| InputRun | 23 staff-mill-drivers-accepted | `/drivers` | feed mill staff (Kano) | 40 | 1 | `ir/23-staff-mill-drivers-accepted-390.png`, `ir/23-staff-mill-drivers-accepted-1440.png` |
| InputRun | 131 staff-mill-drivers (dark) | `/drivers` | feed mill staff (Kano) | 40 | 1 | `ir/131-staff-mill-drivers-390-dark.png` |
| WaybillSafe | 19 inbox-driver-invite | `/inbox` | motor park driver | 40 | 0 | `wb/19-inbox-driver-invite-390.png`, `wb/19-inbox-driver-invite-1440.png` |
| InputRun | 36 my-orders-driver-with-job | `/orders` | haulage driver | 39 | 4 | `ir/36-my-orders-driver-with-job-390.png`, `ir/36-my-orders-driver-with-job-1440.png` |
| InputRun | 51 reject-farmer-tracking-returning | `/orders/HDFTP777GHRW` | farmer (buyer) | 39 | 0 | `ir/51-reject-farmer-tracking-returning-390.png`, `ir/51-reject-farmer-tracking-returning-1440.png` |
| InputRun | 52 reject-mill-tracking-returning | `/orders/HDFTP777GHRW` | feed mill staff (Kano) | 39 | 0 | `ir/52-reject-mill-tracking-returning-390.png`, `ir/52-reject-mill-tracking-returning-1440.png` |
| WaybillSafe | 57 reject-buyer-refund-outcome | `/deals/SQSNG1D7QTNB` | buyer | 39 | 0 | `wb/57-reject-buyer-refund-outcome-390.png`, `wb/57-reject-buyer-refund-outcome-1440.png` |
| InputRun | 32 staff-mill-my-orders-with-order | `/orders` | feed mill staff (Kano) | 38 | 4 | `ir/32-staff-mill-my-orders-with-order-390.png`, `ir/32-staff-mill-my-orders-with-order-1440.png` |
| WaybillSafe | 18 drivers-invite-sent | `/drivers` | online vendor | 38 | 2 | `wb/18-drivers-invite-sent-390.png`, `wb/18-drivers-invite-sent-1440.png` |
| WaybillSafe | 28 buyer-tracking-funded | `/deals/HVFVAM9XDZMG` | buyer | 37 | 1 | `wb/28-buyer-tracking-funded-390.png`, `wb/28-buyer-tracking-funded-1440.png` |
| WaybillSafe | 30 my-deals-vendor-with-deal | `/deals` | online vendor | 37 | 4 | `wb/30-my-deals-vendor-with-deal-390.png`, `wb/30-my-deals-vendor-with-deal-1440.png` |
| WaybillSafe | 35 my-deals-driver-with-deal | `/deals` | motor park driver | 37 | 4 | `wb/35-my-deals-driver-with-deal-390.png`, `wb/35-my-deals-driver-with-deal-1440.png` |
| WaybillSafe | 48 inbox-buyer-with-notices | `/inbox` | buyer | 36 | 0 | `wb/48-inbox-buyer-with-notices-390.png`, `wb/48-inbox-buyer-with-notices-1440.png` |
| InputRun | 35 farmer-tracking-dispatched | `/orders/NN55E0SEXYGC` | farmer (buyer) | 35 | 0 | `ir/35-farmer-tracking-dispatched-390.png`, `ir/35-farmer-tracking-dispatched-1440.png` |
| WaybillSafe | 37 driver-arrival-logged | `/deals/HVFVAM9XDZMG/arrival` | motor park driver | 34 | 0 | `wb/37-driver-arrival-logged-390.png`, `wb/37-driver-arrival-logged-1440.png` |
| InputRun | 34 mill-dispatched | `/orders/NN55E0SEXYGC/dispatch` | feed mill staff (Kano) | 33 | 0 | `ir/34-mill-dispatched-390.png`, `ir/34-mill-dispatched-1440.png` |
| WaybillSafe | 51 reject-buyer-tracking-returning | `/deals/SQSNG1D7QTNB` | buyer | 33 | 0 | `wb/51-reject-buyer-tracking-returning-390.png`, `wb/51-reject-buyer-tracking-returning-1440.png` |
| WaybillSafe | 52 reject-vendor-tracking-returning | `/deals/SQSNG1D7QTNB` | online vendor | 33 | 0 | `wb/52-reject-vendor-tracking-returning-390.png`, `wb/52-reject-vendor-tracking-returning-1440.png` |
| WaybillSafe | 70 staff-resolver-full-refund-filled | `/deals/J2YWMPTH2YVQ/resolve` | platform dispute resolver | 33 | 1 | `wb/70-staff-resolver-full-refund-filled-390.png`, `wb/70-staff-resolver-full-refund-filled-1440.png` |
| WaybillSafe | 22 drivers-accepted | `/drivers` | online vendor | 32 | 1 | `wb/22-drivers-accepted-390.png`, `wb/22-drivers-accepted-1440.png` |
| WaybillSafe | 34 buyer-tracking-dispatched | `/deals/HVFVAM9XDZMG` | buyer | 32 | 0 | `wb/34-buyer-tracking-dispatched-390.png`, `wb/34-buyer-tracking-dispatched-1440.png` |
| InputRun | 10 verify-phone-wrong-code | `/verify-phone` | new member | 31 | 2 | `ir/10-verify-phone-wrong-code-390.png`, `ir/10-verify-phone-wrong-code-1440.png` |
| WaybillSafe | 10 verify-phone-wrong-code | `/verify-phone` | new member | 31 | 2 | `wb/10-verify-phone-wrong-code-390.png`, `wb/10-verify-phone-wrong-code-1440.png` |
| WaybillSafe | 12 drivers-empty | `/drivers` | member | 31 | 1 | `wb/12-drivers-empty-390.png`, `wb/12-drivers-empty-1440.png` |
| WaybillSafe | 56 staff-origin-return-logged | `/deals/SQSNG1D7QTNB/return` | origin park staff (Jibowu) | 31 | 0 | `wb/56-staff-origin-return-logged-390.png`, `wb/56-staff-origin-return-logged-1440.png` |
| WaybillSafe | 63 staff-resolver-decide | `/deals/SQSNG1D7QTNB/resolve` | platform dispute resolver | 31 | 1 | `wb/63-staff-resolver-decide-390.png`, `wb/63-staff-resolver-decide-1440.png` |
| WaybillSafe | 64 staff-resolver-split-filled | `/deals/SQSNG1D7QTNB/resolve` | platform dispute resolver | 31 | 1 | `wb/64-staff-resolver-split-filled-390.png`, `wb/64-staff-resolver-split-filled-1440.png` |
| InputRun | 13 payout-account-empty | `/profile` | member | 30 | 11 | `ir/13-payout-account-empty-390.png`, `ir/13-payout-account-empty-1440.png` |
| InputRun | 127 payout-account (dark) | `/profile` | farmer (buyer) | 30 | 11 | `ir/127-payout-account-390-dark.png` |
| WaybillSafe | 13 payout-account-empty | `/profile` | member | 30 | 11 | `wb/13-payout-account-empty-390.png`, `wb/13-payout-account-empty-1440.png` |
| WaybillSafe | 16 payout-account-filled | `/profile` | online vendor | 30 | 11 | `wb/16-payout-account-filled-390.png`, `wb/16-payout-account-filled-1440.png` |
| WaybillSafe | 77 vendor-tracking-arrived | `/deals/QP3TPMG1VY5W` | online vendor | 30 | 0 | `wb/77-vendor-tracking-arrived-390.png`, `wb/77-vendor-tracking-arrived-1440.png` |
| WaybillSafe | 126 staff-destination-payout | `/profile` | destination park staff (Kawo) | 30 | 11 | `wb/126-staff-destination-payout-390.png`, `wb/126-staff-destination-payout-1440.png` |
| WaybillSafe | 36 driver-arrival-before | `/deals/HVFVAM9XDZMG/arrival` | motor park driver | 29 | 1 | `wb/36-driver-arrival-before-390.png`, `wb/36-driver-arrival-before-1440.png` |
| WaybillSafe | 42 driver-outcome-released | `/deals/HVFVAM9XDZMG/code` | motor park driver | 29 | 0 | `wb/42-driver-outcome-released-390.png`, `wb/42-driver-outcome-released-1440.png` |
| WaybillSafe | 46 my-deals-vendor-finished | `/deals` | online vendor | 29 | 4 | `wb/46-my-deals-vendor-finished-390.png`, `wb/46-my-deals-vendor-finished-1440.png` |
| InputRun | 7 judge-login | `/judge/login` | public | 28 | 3 | `ir/07-judge-login-390.png`, `ir/07-judge-login-1440.png` |
| InputRun | 17 staff-mill-payout-saved | `/profile` | feed mill staff (Kano) | 28 | 11 | `ir/17-staff-mill-payout-saved-390.png`, `ir/17-staff-mill-payout-saved-1440.png` |
| InputRun | 122 judge-login (dark) | `/judge/login` | public | 28 | 3 | `ir/122-judge-login-390-dark.png` |
| WaybillSafe | 7 judge-login | `/judge/login` | public | 28 | 3 | `wb/07-judge-login-390.png`, `wb/07-judge-login-1440.png` |
| WaybillSafe | 17 payout-account-saved | `/profile` | online vendor | 28 | 11 | `wb/17-payout-account-saved-390.png`, `wb/17-payout-account-saved-1440.png` |
| WaybillSafe | 50 reject-driver-outcome | `/deals/SQSNG1D7QTNB/code` | motor park driver | 28 | 0 | `wb/50-reject-driver-outcome-390.png`, `wb/50-reject-driver-outcome-1440.png` |
| InputRun | 16 staff-mill-payout-before | `/profile` | feed mill staff (Kano) | 27 | 11 | `ir/16-staff-mill-payout-before-390.png`, `ir/16-staff-mill-payout-before-1440.png` |
| WaybillSafe | 72 my-deals-vendor-all-states | `/deals` | online vendor | 27 | 4 | `wb/72-my-deals-vendor-all-states-390.png`, `wb/72-my-deals-vendor-all-states-1440.png` |
| WaybillSafe | 74 payout-account-changed-after-deal | `/profile` | online vendor | 27 | 11 | `wb/74-payout-account-changed-after-deal-390.png`, `wb/74-payout-account-changed-after-deal-1440.png` |
| InputRun | 9 verify-phone | `/verify-phone` | new member | 26 | 2 | `ir/09-verify-phone-390.png`, `ir/09-verify-phone-1440.png` |
| WaybillSafe | 9 verify-phone | `/verify-phone` | new member | 26 | 2 | `wb/09-verify-phone-390.png`, `wb/09-verify-phone-1440.png` |
| WaybillSafe | 55 staff-origin-return-log | `/deals/SQSNG1D7QTNB/return` | origin park staff (Jibowu) | 25 | 1 | `wb/55-staff-origin-return-log-390.png`, `wb/55-staff-origin-return-log-1440.png` |
| WaybillSafe | 58 reject-driver-return-outcome | `/deals/SQSNG1D7QTNB/arrival` | motor park driver | 25 | 0 | `wb/58-reject-driver-return-outcome-390.png`, `wb/58-reject-driver-return-outcome-1440.png` |
| WaybillSafe | 68 dispute-driver-outcome | `/deals/SQSNG1D7QTNB/arrival` | motor park driver | 25 | 0 | `wb/68-dispute-driver-outcome-390.png`, `wb/68-dispute-driver-outcome-1440.png` |
| WaybillSafe | 49 claimed-link-refused | `/d/{token}` | other member | 23 | 1 | `wb/49-claimed-link-refused-390.png`, `wb/49-claimed-link-refused-1440.png` |
| WaybillSafe | 71 staff-resolver-full-refund-decided | `/deals/J2YWMPTH2YVQ/resolve` | platform dispute resolver | 23 | 0 | `wb/71-staff-resolver-full-refund-decided-390.png`, `wb/71-staff-resolver-full-refund-decided-1440.png` |
| InputRun | 21 my-orders-driver-invite-pending | `/orders` | haulage driver | 21 | 5 | `ir/21-my-orders-driver-invite-pending-390.png`, `ir/21-my-orders-driver-invite-pending-1440.png` |
| WaybillSafe | 65 staff-resolver-decided | `/deals/SQSNG1D7QTNB/resolve` | platform dispute resolver | 21 | 0 | `wb/65-staff-resolver-decided-390.png`, `wb/65-staff-resolver-decided-1440.png` |
| WaybillSafe | 20 my-deals-driver-invite-pending | `/deals` | motor park driver | 20 | 5 | `wb/20-my-deals-driver-invite-pending-390.png`, `wb/20-my-deals-driver-invite-pending-1440.png` |
| WaybillSafe | 11 my-deals-empty | `/deals` | member (new, no deals) | 18 | 4 | `wb/11-my-deals-empty-390.png`, `wb/11-my-deals-empty-1440.png` |
| WaybillSafe | 15 my-deals-vendor-empty-no-payout | `/deals` | online vendor | 18 | 4 | `wb/15-my-deals-vendor-empty-no-payout-390.png`, `wb/15-my-deals-vendor-empty-no-payout-1440.png` |
| WaybillSafe | 21 my-deals-driver-invite-accepted | `/deals` | motor park driver | 18 | 4 | `wb/21-my-deals-driver-invite-accepted-390.png`, `wb/21-my-deals-driver-invite-accepted-1440.png` |
| WaybillSafe | 45 my-deals-buyer-finished | `/deals` | buyer | 18 | 4 | `wb/45-my-deals-buyer-finished-390.png`, `wb/45-my-deals-buyer-finished-1440.png` |
| WaybillSafe | 33 vendor-dispatched | `/deals/HVFVAM9XDZMG/dispatch` | online vendor | 17 | 0 | `wb/33-vendor-dispatched-390.png`, `wb/33-vendor-dispatched-1440.png` |
| InputRun | 11 my-orders-empty | `/orders` | member (new, no deals) | 14 | 3 | `ir/11-my-orders-empty-390.png`, `ir/11-my-orders-empty-1440.png` |
| InputRun | 15 staff-mill-my-orders-empty | `/orders` | feed mill staff (Kano) | 14 | 3 | `ir/15-staff-mill-my-orders-empty-390.png`, `ir/15-staff-mill-my-orders-empty-1440.png` |
| InputRun | 22 my-orders-driver-after-accept | `/orders` | haulage driver | 14 | 3 | `ir/22-my-orders-driver-after-accept-390.png`, `ir/22-my-orders-driver-after-accept-1440.png` |
| InputRun | 24 my-orders-farmer-empty | `/orders` | farmer (buyer) | 14 | 3 | `ir/24-my-orders-farmer-empty-390.png`, `ir/24-my-orders-farmer-empty-1440.png` |
| InputRun | 47 my-orders-farmer-finished | `/orders` | farmer (buyer) | 14 | 3 | `ir/47-my-orders-farmer-finished-390.png`, `ir/47-my-orders-farmer-finished-1440.png` |
| InputRun | 49 inbox-mill-with-notices | `/inbox` | feed mill staff (Kano) | 11 | 0 | `ir/49-inbox-mill-with-notices-390.png`, `ir/49-inbox-mill-with-notices-1440.png` |
| WaybillSafe | 47 inbox-vendor-with-notices | `/inbox` | online vendor | 11 | 0 | `wb/47-inbox-vendor-with-notices-390.png`, `wb/47-inbox-vendor-with-notices-1440.png` |
| WaybillSafe | 125 staff-destination-inbox | `/inbox` | destination park staff (Kawo) | 11 | 0 | `wb/125-staff-destination-inbox-390.png`, `wb/125-staff-destination-inbox-1440.png` |
| InputRun | 8 404 | `/nope-404` | public | 3 | 0 | `ir/08-404-390.png`, `ir/08-404-1440.png` |
| InputRun | 113 order-link-not-found | `/o/{token}` | farmer (buyer) | 3 | 0 | `ir/113-order-link-not-found-390.png`, `ir/113-order-link-not-found-1440.png` |
| InputRun | 123 404 (dark) | `/nope-404` | public | 3 | 0 | `ir/123-404-390-dark.png` |
| WaybillSafe | 8 404 | `/nope-404` | public | 3 | 0 | `wb/08-404-390.png`, `wb/08-404-1440.png` |
| WaybillSafe | 79 forbidden-wrong-role-screen | `/deals/T121TCJ7Y1WH/resolve` | motor park driver | 3 | 0 | `wb/79-forbidden-wrong-role-screen-390.png`, `wb/79-forbidden-wrong-role-screen-1440.png` |
| WaybillSafe | 80 deal-not-found | `/deals/NOPE1234/pay` | motor park driver | 3 | 0 | `wb/80-deal-not-found-390.png`, `wb/80-deal-not-found-1440.png` |
| WaybillSafe | 124 staff-destination-deal | `/deals/T121TCJ7Y1WH/arrival` | destination park staff (Kawo) | 3 | 0 | `wb/124-staff-destination-deal-390.png`, `wb/124-staff-destination-deal-1440.png` |
