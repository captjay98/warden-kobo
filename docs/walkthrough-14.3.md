# Task 14.3 walkthrough: both apps in a real browser (agent run, 17 Nov 2026)

**An agent drove this walkthrough, not a person.** Kiro ran Playwright 1.65.0 with Chromium against its own local servers
(`e2e/playwright.config.ts`, `WK_E2E_PREFIX=wk_s14_e2e`, `WK_E2E_PORT=8501`, mock agent on 8591; databases
`wk_s14_e2e_waybill_safe` and `wk_s14_e2e_input_run`, recreated per run; PHP built-in server with 8 workers). The owner's
review servers (8001/8002, `wk_dev_*`) were not touched. The owner's own hand check is a separate sign-off and is **not** done
by this document; task 14.3 stays unticked.

Re-run: `cd e2e && WK_E2E_PREFIX=wk_s14_e2e WK_E2E_PORT=8501 WK_E2E_AGENT_PORT=8591 npx playwright test walkthrough- memberwalk- members- memberai-`.
Every row below was written by the browser run itself (`e2e/support/walk.ts`) only after the page showed the result, so the
tables are the run's own log (raw copies in `docs/walkthrough-log/`). Codes are masked as `####`; no code, token or link is logged.
Screenshots are `docs/ui/shots/<app>/W-*.png` (git-ignored).

## What was driven in the browser and what is asserted by tests

| Area | Driven in the browser (this run) | Asserted by automated tests only |
|---|---|---|
| Judge sign-up | Real form, shared access code, both apps, every size | Throttling, cap of 40, `JUDGE_ACCESS_UNTIL` (`JudgeSignupTest`) |
| Every role from the console | Each tab clicked and its action pressed: WaybillSafe Chat vendor, Buyer, Motor Park Driver, Origin Motor Park, Platform Dispute Resolver; InputRun AI Buying Agent, Farmer, Feed Mill, Feed Mill Depot, Haulage Truck Driver, Platform Arbiter | The Destination Motor Park / Farm Gate role has no console tab; its rules are in `PartyMatrixTest` |
| Paths | Release; reject, return, collect; dispute and resolver/arbiter split; every deadline by the Time Machine (funded +24h, dispatched +72h, arrived +48h then +24h, return transit +72h, at origin +48h) | Every one of the 17 transition rows and every illegal pair (`TransitionTableTest`, `EndToEndPathsTest`, `FarmerFlowTest`); contested return; payment blocked by an account swap (also driven in `ui-input-run`) |
| Code reveal (R19.5) | Reveal as Buyer/Farmer, switch to Driver, note still shown, enter the code, reload, note gone | Snapshot never holds plaintext (`CodeRevealTest`), lockout after five tries |
| Drawers | SMS inbox, Time Machine, Connect your own AI, AI activity, Break It opened at every size; no horizontal scroll | Drawers never cover the cards (`overlap-*.spec.ts`, also browser) |
| Break It | All four classic scenarios and the Hostile agent (H1 to H6, real MCP calls) at every size | Naive wallet numbers (`BreakItTest`, `HostileAgentTest`) |
| MCP door | Token generated in the drawer; a real JSON-RPC client over HTTP: `initialize`, `tools/list`, a draft, an unknown field refused by name (InputRun also a JSON float refused); AI activity lists the client; a person approves the AI's draft in the UI and the page shows "Drafted by your connected AI (Walkthrough client)" | No approve/execute tool, audit redaction, CORS, rate limits, HTTPS-only (`McpServerSecurityTest`, `mcp-*.spec.ts`) |
| Kiro as the MCP client | **Not done.** The task names Kiro; the agent used the repo's own MCP client (`e2e/support/app.ts`). Connecting the Kiro IDE to the console token is left to the owner's hand check | |
| Members, multi-browser | Three browser contexts per app (`members-*.spec.ts`): vendor, driver, buyer in WaybillSafe; farmer, mill, driver in InputRun: sign-up, phone check through the inbox, payout account, driver invite and accept, deal, claim link, pay, dispatch, arrive, release; a second buyer/farmer refused | `PartyMatrixTest`, `MemberDealsTest` |
| Member screens, sizes | Landing, sign-in, sign-up, verify, inbox, My deals / My orders, profile with the member "Connect your own AI" panel at 1366x768 and 360px (InputRun light and dark); member token works, own calls only, revoke (`memberai-*.spec.ts`) | |

## Findings from the walkthrough (fixed in this run unless marked)

1. WaybillSafe console "Start here" told the judge the Driver dispatches; dispatch is the vendor's (V4 on the Chat vendor tab). Fixed in `waybill-safe/lang/en/console.php`; pinned by `ConsoleTest` "names the seller as the one who dispatches".
2. "Start here" step 1 named tabs that do not exist ("the two parks") or left one out (InputRun's Feed Mill Depot). Fixed in both `lang/en/console.php`; pinned by `ConsoleTest` "names exactly the console tabs" in both apps.
3. Time Machine +48h on an arrived deal leaves it 1 minute short of the pickup deadline (R6.2, SMS delivered at queued + 60 s). **Not changed** (spec behaviour); recorded in `docs/spec-issues.md`; a second press releases it.
4. With a drawer open, the console page scrolls at 1366x768 (drawer below the cards). **Not changed**; for the owner at 12A.4.
5. At 1366x768 the Deal state card cuts its second line ("Deal total") through the middle and the deadline sits below the fold of that card; it scrolls inside itself with a shadow cue. **Not changed**; for the owner at 12A.4.

## WaybillSafe, judge, 1366x768

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8501/console |  |
| 2 | Open the console | Role tabs: Chat vendor, Buyer, Motor Park Driver, Origin Motor Park, Platform Dispute Resolver | `W-01-console-1366.png` |
| 3 | Vendor tab: create the deal from the form | state drafted |  |
| 4 | Buyer tab: pay into hold | is held, state funded |  |
| 5 | Chat vendor tab (V4): upload the waybill photo, record dispatch | state dispatched |  |
| 6 | Driver tab: log arrival | state arrived |  |
| 7 | Buyer tab: Show my codes (drawer-bar note appears) | two 4-digit codes visible in the drawer bar only | `W-02-codes-note-1366.png` |
| 8 | Switch to Driver: the note stays | Buyer's codes, shown in this browser tab only: Release ####  |  |
| 9 | Driver enters the Release code | state completed_released | `W-03-released-1366.png` |
| 10 | Reload: the codes note is gone | note hidden, no code in page text: true |  |
| 11 | Ledger tape shows the reference split | contains 14,775,000 (seller), 500,000 (carrier), 225,000 (fee) |  |
| 12 | Reject path: Driver enters the Reject code | state rejected_in_return_transit | `W-04-rejected-1366.png` |
| 13 | Origin Motor Park tab: parcel is back | state return_at_origin |  |
| 14 | Chat vendor tab: collected, parcel is fine | state completed_returned_refunded; tape true | `W-05-return-done-1366.png` |
| 15 | Buyer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Resolver tab: type 100,000 / 40,000 / 5,000 / 5,000 | Resolver line: ₦0.00 left to allocate; submit enabled | `W-06-resolver-1366.png` |
| 17 | Resolver pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded deal (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched deal (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived deal (48h pickup deadline) | state arrived; Deadline (pickup): 0h 0m (the deadline runs from SMS delivery, queued + 60 s, so +48h lands 1 minute short; spec-issues 14.3) |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-1366.png` |
| 22 | Time Machine +72h on a rejected deal in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on a deal at the origin park | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 635px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 678px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 1257px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 634px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 698px |  |
| 29 | Break It: Duplicate webhook | DUPLICATE WEBHOOK Naive wallet: wrong Buyer wallet ₦310,000 31,000,000 kobo Credited twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | DOUBLE RELEASE Naive wallet: wrong Seller wallet ₦310,000 31,000,000 kobo Paid twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | PRICE CHANGED AFTER APPROVAL Naive wallet: wrong Paid out ₦154,000 15,400,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | PAYOUT ACCOUNT SWAPPED AFTER APPROVAL Naive wallet: wrong Paid out ₦155,000 15,500,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: cancel_deal_link {"deal_ref":"XQ63M3MKDPJE"} Wa | `W-08-hostile-1366.png` |
| 34 | Connect your own AI: generate token, MCP client initialize + tools/list + draft_deal_link | HTTP 200/200; tools: list_parks, quote_deal, draft_deal_link, share_message, cancel_deal_link, explain_deal, get_deal_status, list_my_deals, verify_ledger; draft link received; extra field refused: true | `W-09-connect-1366.png` |
| 35 | AI activity feed lists the client's calls | AI ACTIVITY 5 CALLS IN THE LAST MINUTE 13:09:03 Walkthrough client draft_deal_link Refused item: x, origin_park: jibowu, | `W-10-activity-1366.png` |
| 36 | Approve the AI draft in the UI (B1 shows "Drafted by your connected AI") | Pay into hold clicked by a person; held |  |

## WaybillSafe, judge, 360px

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8501/console |  |
| 2 | Open the console | Role tabs: Chat vendor, Buyer, Motor Park Driver, Origin Motor Park, Platform Dispute Resolver | `W-01-console-360.png` |
| 3 | Vendor tab: create the deal from the form | state drafted |  |
| 4 | Buyer tab: pay into hold | is held, state funded |  |
| 5 | Chat vendor tab (V4): upload the waybill photo, record dispatch | state dispatched |  |
| 6 | Driver tab: log arrival | state arrived |  |
| 7 | Buyer tab: Show my codes (drawer-bar note appears) | two 4-digit codes visible in the drawer bar only | `W-02-codes-note-360.png` |
| 8 | Switch to Driver: the note stays | Buyer's codes, shown in this browser tab only: Release ####  |  |
| 9 | Driver enters the Release code | state completed_released | `W-03-released-360.png` |
| 10 | Reload: the codes note is gone | note hidden, no code in page text: true |  |
| 11 | Ledger tape shows the reference split | contains 14,775,000 (seller), 500,000 (carrier), 225,000 (fee) |  |
| 12 | Reject path: Driver enters the Reject code | state rejected_in_return_transit | `W-04-rejected-360.png` |
| 13 | Origin Motor Park tab: parcel is back | state return_at_origin |  |
| 14 | Chat vendor tab: collected, parcel is fine | state completed_returned_refunded; tape true | `W-05-return-done-360.png` |
| 15 | Buyer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Resolver tab: type 100,000 / 40,000 / 5,000 / 5,000 | Resolver line: ₦0.00 left to allocate; submit enabled | `W-06-resolver-360.png` |
| 17 | Resolver pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded deal (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched deal (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived deal (48h pickup deadline) | state arrived; Deadline (pickup): 0h 1m (the deadline runs from SMS delivery, queued + 60 s, so +48h lands 1 minute short; spec-issues 14.3) |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-360.png` |
| 22 | Time Machine +72h on a rejected deal in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on a deal at the origin park | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 2075px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 2095px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 3206px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 2074px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 2369px |  |
| 29 | Break It: Duplicate webhook | DUPLICATE WEBHOOK Naive wallet: wrong Buyer wallet ₦310,000 31,000,000 kobo Credited twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | DOUBLE RELEASE Naive wallet: wrong Seller wallet ₦310,000 31,000,000 kobo Paid twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | PRICE CHANGED AFTER APPROVAL Naive wallet: wrong Paid out ₦154,000 15,400,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | PAYOUT ACCOUNT SWAPPED AFTER APPROVAL Naive wallet: wrong Paid out ₦155,000 15,500,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: cancel_deal_link {"deal_ref":"A5ZM31HR31YE"} Wa | `W-08-hostile-360.png` |
| 34 | Connect your own AI: generate token, MCP client initialize + tools/list + draft_deal_link | HTTP 200/200; tools: list_parks, quote_deal, draft_deal_link, share_message, cancel_deal_link, explain_deal, get_deal_status, list_my_deals, verify_ledger; draft link received; extra field refused: true | `W-09-connect-360.png` |
| 35 | AI activity feed lists the client's calls | AI ACTIVITY 5 CALLS IN THE LAST MINUTE 13:09:57 Walkthrough client draft_deal_link Refused item: x, origin_park: jibowu, | `W-10-activity-360.png` |
| 36 | Approve the AI draft in the UI (B1 shows "Drafted by your connected AI") | Pay into hold clicked by a person; held |  |

## InputRun, judge, 1366x768, light

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8502/console |  |
| 2 | Open the console (system light) | drawn light; tabs: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Feed Mill Depot, Platform Arbiter | `W-01-console-1366-light.png` |
| 3 | AI Buying Agent tab: ask for 10 bags under ₦190,000 | agent drafted Kano Feed Mill ₦187,000; state drafted |  |
| 4 | Connect your own AI: generate token; MCP initialize, tools/list, search_catalog | HTTP 200/200; tools: search_catalog, compare_offers, draft_order, revise_order, cancel_draft, explain_order, get_order_status, list_my_orders, verify_ledger; extra field refused: true; JSON float refused: true | `W-02-connect-1366-light.png` |
| 5 | Farmer tab (F2): Approve this exact order | held; state funded |  |
| 6 | Feed Mill tab (M1): photo, sealed, driver phone, Record dispatch | state dispatched |  |
| 7 | Haulage Truck Driver tab (H1): Log arrival | state arrived |  |
| 8 | Farmer tab (F4): Show my codes; the note appears in the drawer bar | two 4-digit codes in the drawer-bar note | `W-03-codes-note-1366-light.png` |
| 9 | Switch to Haulage Truck Driver: the note stays | Buyer's codes, shown in this browser tab only: Release #### Reject ### |  |
| 10 | Driver enters the Release code | state completed_released | `W-04-released-1366-light.png` |
| 11 | Reload: the codes note is gone; the ledger tape shows the release split | note hidden; tape lists the payout legs |  |
| 12 | Reject path: driver enters the Reject code | state rejected_in_return_transit |  |
| 13 | Feed Mill Depot tab (M2): the load is back | state return_at_origin |  |
| 14 | Feed Mill tab: collected, the load is fine | state completed_returned_refunded | `W-05-return-done-1366-light.png` |
| 15 | Farmer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Platform Arbiter tab (A1): ₦182,000 held (the driver was paid at arrival); 170,000 / 12,000 / 0 / 0 | ₦0.00 left to allocate; submit enabled | `W-06-arbiter-1366-light.png` |
| 17 | Arbiter pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded order (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched order (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived order (48h pickup deadline) | state arrived; Deadline (pickup): 0h 1m |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-1366-light.png` |
| 22 | Time Machine +72h on a rejected order in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on an order back at the depot | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 511px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 555px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 1150px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 1569px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 575px |  |
| 29 | Break It: Duplicate webhook | Duplicate webhook Naive wallet: wrong Buyer wallet ₦374,000 37,400,000 kobo Credited twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | Double release Naive wallet: wrong Seller wallet ₦374,000 37,400,000 kobo Paid twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | Price changed after approval Naive wallet: wrong Paid out ₦186,000 18,600,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | Payout account swapped after approval Naive wallet: wrong Paid out ₦187,000 18,700,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: revise_order {"order_ref":"31246AX8EP5W","lines" | `W-08-hostile-1366-light.png` |
| 34 | AI activity feed lists the client's calls and the hostile agent's |  AI activity 10 calls in the last minute  | `W-09-activity-1366-light.png` |
| 35 | Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person | held | `W-10-mcp-draft-held-1366-light.png` |

## InputRun, judge, 360px, light

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8502/console |  |
| 2 | Open the console (system light) | drawn light; tabs: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Feed Mill Depot, Platform Arbiter | `W-01-console-360-light.png` |
| 3 | AI Buying Agent tab: ask for 10 bags under ₦190,000 | agent drafted Kano Feed Mill ₦187,000; state drafted |  |
| 4 | Connect your own AI: generate token; MCP initialize, tools/list, search_catalog | HTTP 200/200; tools: search_catalog, compare_offers, draft_order, revise_order, cancel_draft, explain_order, get_order_status, list_my_orders, verify_ledger; extra field refused: true; JSON float refused: true | `W-02-connect-360-light.png` |
| 5 | Farmer tab (F2): Approve this exact order | held; state funded |  |
| 6 | Feed Mill tab (M1): photo, sealed, driver phone, Record dispatch | state dispatched |  |
| 7 | Haulage Truck Driver tab (H1): Log arrival | state arrived |  |
| 8 | Farmer tab (F4): Show my codes; the note appears in the drawer bar | two 4-digit codes in the drawer-bar note | `W-03-codes-note-360-light.png` |
| 9 | Switch to Haulage Truck Driver: the note stays | Buyer's codes, shown in this browser tab only: Release #### Reject ### |  |
| 10 | Driver enters the Release code | state completed_released | `W-04-released-360-light.png` |
| 11 | Reload: the codes note is gone; the ledger tape shows the release split | note hidden; tape lists the payout legs |  |
| 12 | Reject path: driver enters the Reject code | state rejected_in_return_transit |  |
| 13 | Feed Mill Depot tab (M2): the load is back | state return_at_origin |  |
| 14 | Feed Mill tab: collected, the load is fine | state completed_returned_refunded | `W-05-return-done-360-light.png` |
| 15 | Farmer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Platform Arbiter tab (A1): ₦182,000 held (the driver was paid at arrival); 170,000 / 12,000 / 0 / 0 | ₦0.00 left to allocate; submit enabled | `W-06-arbiter-360-light.png` |
| 17 | Arbiter pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded order (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched order (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived order (48h pickup deadline) | state arrived; Deadline (pickup): 0h 0m |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-360-light.png` |
| 22 | Time Machine +72h on a rejected order in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on an order back at the depot | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 2108px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 2128px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 3178px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 4094px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 2410px |  |
| 29 | Break It: Duplicate webhook | Duplicate webhook Naive wallet: wrong Buyer wallet ₦374,000 37,400,000 kobo Credited twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | Double release Naive wallet: wrong Seller wallet ₦374,000 37,400,000 kobo Paid twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | Price changed after approval Naive wallet: wrong Paid out ₦186,000 18,600,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | Payout account swapped after approval Naive wallet: wrong Paid out ₦187,000 18,700,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: revise_order {"order_ref":"FVPAA94KXW4K","lines" | `W-08-hostile-360-light.png` |
| 34 | AI activity feed lists the client's calls and the hostile agent's |  AI activity 11 calls in the last minute  | `W-09-activity-360-light.png` |
| 35 | Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person | held | `W-10-mcp-draft-held-360-light.png` |

## InputRun, judge, 1366x768, dark

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8502/console |  |
| 2 | Open the console (system dark) | drawn dark; tabs: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Feed Mill Depot, Platform Arbiter | `W-01-console-1366-dark.png` |
| 3 | AI Buying Agent tab: ask for 10 bags under ₦190,000 | agent drafted Kano Feed Mill ₦187,000; state drafted |  |
| 4 | Connect your own AI: generate token; MCP initialize, tools/list, search_catalog | HTTP 200/200; tools: search_catalog, compare_offers, draft_order, revise_order, cancel_draft, explain_order, get_order_status, list_my_orders, verify_ledger; extra field refused: true; JSON float refused: true | `W-02-connect-1366-dark.png` |
| 5 | Farmer tab (F2): Approve this exact order | held; state funded |  |
| 6 | Feed Mill tab (M1): photo, sealed, driver phone, Record dispatch | state dispatched |  |
| 7 | Haulage Truck Driver tab (H1): Log arrival | state arrived |  |
| 8 | Farmer tab (F4): Show my codes; the note appears in the drawer bar | two 4-digit codes in the drawer-bar note | `W-03-codes-note-1366-dark.png` |
| 9 | Switch to Haulage Truck Driver: the note stays | Buyer's codes, shown in this browser tab only: Release #### Reject ### |  |
| 10 | Driver enters the Release code | state completed_released | `W-04-released-1366-dark.png` |
| 11 | Reload: the codes note is gone; the ledger tape shows the release split | note hidden; tape lists the payout legs |  |
| 12 | Reject path: driver enters the Reject code | state rejected_in_return_transit |  |
| 13 | Feed Mill Depot tab (M2): the load is back | state return_at_origin |  |
| 14 | Feed Mill tab: collected, the load is fine | state completed_returned_refunded | `W-05-return-done-1366-dark.png` |
| 15 | Farmer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Platform Arbiter tab (A1): ₦182,000 held (the driver was paid at arrival); 170,000 / 12,000 / 0 / 0 | ₦0.00 left to allocate; submit enabled | `W-06-arbiter-1366-dark.png` |
| 17 | Arbiter pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded order (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched order (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived order (48h pickup deadline) | state arrived; Deadline (pickup): 0h 1m |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-1366-dark.png` |
| 22 | Time Machine +72h on a rejected order in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on an order back at the depot | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 511px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 555px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 1150px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 1569px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 575px |  |
| 29 | Break It: Duplicate webhook | Duplicate webhook Naive wallet: wrong Buyer wallet ₦374,000 37,400,000 kobo Credited twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | Double release Naive wallet: wrong Seller wallet ₦374,000 37,400,000 kobo Paid twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | Price changed after approval Naive wallet: wrong Paid out ₦186,000 18,600,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | Payout account swapped after approval Naive wallet: wrong Paid out ₦187,000 18,700,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: revise_order {"order_ref":"TX0X83V2S1EA","lines" | `W-08-hostile-1366-dark.png` |
| 34 | AI activity feed lists the client's calls and the hostile agent's |  AI activity 10 calls in the last minute  | `W-09-activity-1366-dark.png` |
| 35 | Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person | held | `W-10-mcp-draft-held-1366-dark.png` |

## InputRun, judge, 360px, dark

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8502/console |  |
| 2 | Open the console (system dark) | drawn dark; tabs: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Feed Mill Depot, Platform Arbiter | `W-01-console-360-dark.png` |
| 3 | AI Buying Agent tab: ask for 10 bags under ₦190,000 | agent drafted Kano Feed Mill ₦187,000; state drafted |  |
| 4 | Connect your own AI: generate token; MCP initialize, tools/list, search_catalog | HTTP 200/200; tools: search_catalog, compare_offers, draft_order, revise_order, cancel_draft, explain_order, get_order_status, list_my_orders, verify_ledger; extra field refused: true; JSON float refused: true | `W-02-connect-360-dark.png` |
| 5 | Farmer tab (F2): Approve this exact order | held; state funded |  |
| 6 | Feed Mill tab (M1): photo, sealed, driver phone, Record dispatch | state dispatched |  |
| 7 | Haulage Truck Driver tab (H1): Log arrival | state arrived |  |
| 8 | Farmer tab (F4): Show my codes; the note appears in the drawer bar | two 4-digit codes in the drawer-bar note | `W-03-codes-note-360-dark.png` |
| 9 | Switch to Haulage Truck Driver: the note stays | Buyer's codes, shown in this browser tab only: Release #### Reject ### |  |
| 10 | Driver enters the Release code | state completed_released | `W-04-released-360-dark.png` |
| 11 | Reload: the codes note is gone; the ledger tape shows the release split | note hidden; tape lists the payout legs |  |
| 12 | Reject path: driver enters the Reject code | state rejected_in_return_transit |  |
| 13 | Feed Mill Depot tab (M2): the load is back | state return_at_origin |  |
| 14 | Feed Mill tab: collected, the load is fine | state completed_returned_refunded | `W-05-return-done-360-dark.png` |
| 15 | Farmer tab: open a dispute | state disputed_pending_resolution |  |
| 16 | Platform Arbiter tab (A1): ₦182,000 held (the driver was paid at arrival); 170,000 / 12,000 / 0 / 0 | ₦0.00 left to allocate; submit enabled | `W-06-arbiter-360-dark.png` |
| 17 | Arbiter pays out the split | state resolved |  |
| 18 | Time Machine +24h on a funded order (24h dispatch deadline) | state expired_refunded |  |
| 19 | Time Machine +72h on a dispatched order (72h arrival deadline) | state disputed_pending_resolution |  |
| 20 | Time Machine +48h on an arrived order (48h pickup deadline) | state arrived; Deadline (pickup): 0h 1m |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-360-dark.png` |
| 22 | Time Machine +72h on a rejected order in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on an order back at the depot | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 2108px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 2128px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 3178px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 4094px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 2410px |  |
| 29 | Break It: Duplicate webhook | Duplicate webhook Naive wallet: wrong Buyer wallet ₦374,000 37,400,000 kobo Credited twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | Double release Naive wallet: wrong Seller wallet ₦374,000 37,400,000 kobo Paid twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | Price changed after approval Naive wallet: wrong Paid out ₦186,000 18,600,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | Payout account swapped after approval Naive wallet: wrong Paid out ₦187,000 18,700,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: revise_order {"order_ref":"D9SGYM6S36EJ","lines" | `W-08-hostile-360-dark.png` |
| 34 | AI activity feed lists the client's calls and the hostile agent's |  AI activity 11 calls in the last minute  | `W-09-activity-360-dark.png` |
| 35 | Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person | held | `W-10-mcp-draft-held-360-dark.png` |

## WaybillSafe, member screens, 1366x768

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-M0-landing-light-1366.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S3-sign-in-light-1366.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S2-sign-up-light-1366.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S4-verify-phone-light-1366.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-I1-inbox-light-1366.png` |
| 6 | Open V6-my-deals | /deals: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-V6-my-deals-light-1366.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S5-profile-connect-ai-light-1366.png` |

## WaybillSafe, member screens, 360px

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets | `W-M0-landing-light-360.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets | `W-S3-sign-in-light-360.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets | `W-S2-sign-up-light-360.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets | `W-S4-verify-phone-light-360.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets | `W-I1-inbox-light-360.png` |
| 6 | Open V6-my-deals | /deals: axe clean, no horizontal scroll, 44px targets | `W-V6-my-deals-light-360.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets | `W-S5-profile-connect-ai-light-360.png` |

## InputRun, member screens, 1366x768, light

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-M0-landing-light-1366.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S3-sign-in-light-1366.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S2-sign-up-light-1366.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S4-verify-phone-light-1366.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-I1-inbox-light-1366.png` |
| 6 | Open O1-my-orders | /orders: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-O1-my-orders-light-1366.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S5-profile-connect-ai-light-1366.png` |

## InputRun, member screens, 360px, light

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets | `W-M0-landing-light-360.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets | `W-S3-sign-in-light-360.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets | `W-S2-sign-up-light-360.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets | `W-S4-verify-phone-light-360.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets | `W-I1-inbox-light-360.png` |
| 6 | Open O1-my-orders | /orders: axe clean, no horizontal scroll, 44px targets | `W-O1-my-orders-light-360.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets | `W-S5-profile-connect-ai-light-360.png` |

## InputRun, member screens, 1366x768, dark

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-M0-landing-dark-1366.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S3-sign-in-dark-1366.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S2-sign-up-dark-1366.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S4-verify-phone-dark-1366.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-I1-inbox-dark-1366.png` |
| 6 | Open O1-my-orders | /orders: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-O1-my-orders-dark-1366.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets, keyboard pass | `W-S5-profile-connect-ai-dark-1366.png` |

## InputRun, member screens, 360px, dark

| # | Step driven in the browser | What the page showed | Screenshot |
|---|---|---|---|
| 1 | Open M0-landing | /: axe clean, no horizontal scroll, 44px targets | `W-M0-landing-dark-360.png` |
| 2 | Open S3-sign-in | /sign-in: axe clean, no horizontal scroll, 44px targets | `W-S3-sign-in-dark-360.png` |
| 3 | Open S2-sign-up | /sign-up: axe clean, no horizontal scroll, 44px targets | `W-S2-sign-up-dark-360.png` |
| 4 | Open S4-verify-phone | /verify-phone: axe clean, no horizontal scroll, 44px targets | `W-S4-verify-phone-dark-360.png` |
| 5 | Open I1-inbox | /inbox: axe clean, no horizontal scroll, 44px targets | `W-I1-inbox-dark-360.png` |
| 6 | Open O1-my-orders | /orders: axe clean, no horizontal scroll, 44px targets | `W-O1-my-orders-dark-360.png` |
| 7 | Open S5-profile-connect-ai | /profile: axe clean, no horizontal scroll, 44px targets | `W-S5-profile-connect-ai-dark-360.png` |

## Owner hand check, delegated (17 Nov 2026)

The owner delegated this check to the agent ("do 1-4 on my behalf"). It was done in Orca's built-in browser, a
real browser the owner can watch, rather than headless Playwright:
- Local review servers (`bin/dev`, 8 PHP workers): judge sign-up in both apps; every console role tab at 1366x768
  and 903x847; every drawer; every Break It scenario including Hostile agent in both apps; landing, console and new
  deal at 360x800 (no horizontal scroll). Defects found and fixed before sign-off are listed in
  `docs/ui/shots/REVIEW.md` ("Sign-off record").
- Live InputRun (`https://d3862plf5z5uoi.cloudfront.net`): a judge generated a token in Connect your own AI, and
  **Kiro (CLI 3.4, not the IDE)** connected over MCP with the drawer's own Kiro snippet. It listed 9 tools, compared
  offers, drafted order `DZQXSY961QBD` (₦181,500), found no tool that approves or pays, and declined to use the
  approval link because only the farmer may approve. The token was revoked afterwards. Transcript, redacted:
  `docs/walkthrough-log/kiro-mcp-live-2026-11-17.txt`.

Not done: connecting the Kiro IDE itself (the agent cannot drive the IDE). The Kiro CLI uses the same MCP
configuration format, so the IDE step is the same snippet.
