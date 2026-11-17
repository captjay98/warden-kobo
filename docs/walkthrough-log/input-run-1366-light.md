| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:9102/console |  |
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
| 20 | Time Machine +48h on an arrived order (48h pickup deadline) | state arrived; Deadline (pickup): 0h 0m |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-1366-light.png` |
| 22 | Time Machine +72h on a rejected order in return transit | state completed_not_returned |  |
| 23 | Time Machine +48h on an order back at the depot | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 715px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 759px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 1354px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 1773px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 779px |  |
| 29 | Break It: Duplicate webhook | Duplicate webhook Naive wallet: wrong Buyer wallet ₦374,000 37,400,000 kobo Credited twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | Double release Naive wallet: wrong Seller wallet ₦374,000 37,400,000 kobo Paid twice: it should be ₦187,000 (18,700,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | Price changed after approval Naive wallet: wrong Paid out ₦186,000 18,600,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | Payout account swapped after approval Naive wallet: wrong Paid out ₦187,000 18,700,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: revise_order {"order_ref":"2MV1JHMV6ZQH","lines" | `W-08-hostile-1366-light.png` |
| 34 | AI activity feed lists the client's calls and the hostile agent's |  AI activity 10 calls in the last minute  | `W-09-activity-1366-light.png` |
| 35 | Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person | held | `W-10-mcp-draft-held-1366-light.png` |
