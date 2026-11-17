| 1 | Sign up as a judge (access code, name, password) | http://127.0.0.1:8951/console |  |
| 2 | Open the console | Role tabs: Chat vendor, Buyer, Motor Park Driver, Origin Motor Park, Platform Dispute Resolver | `W-01-console-1366.png` |
| 3 | Vendor tab: create the deal from the form | state drafted |  |
| 4 | Buyer tab: pay into hold | is held, state funded |  |
| 5 | Chat vendor tab (V4): upload the waybill photo, record dispatch | state dispatched |  |
| 6 | Driver tab: log arrival | state arrived |  |
| 7 | Buyer tab: Show my codes (drawer-bar note appears) | two 4-digit codes visible in the drawer bar only | `W-02-codes-note-1366.png` |
| 8 | Switch to Driver: the note stays | Buyer's codes, shown in this browser tab only: Release #### Reject ### |  |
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
| 20 | Time Machine +48h on an arrived deal (48h pickup deadline) | state arrived; Deadline (pickup): 0h 1m (the deadline runs from SMS delivery, queued + 60 s, so +48h lands 1 minute short; spec-issues 14.3) |  |
| 21 | Time Machine +24h more: the pickup deadline passes | state completed_auto_released | `W-07-auto-release-1366.png` |
| 22 | Time Machine +72h on a rejected deal in return transit | state rejected_in_return_transit |  |
| 23 | Time Machine +48h on a deal at the origin park | state completed_returned_refunded |  |
| 24 | Open drawer SMS inbox | no horizontal scroll: true; page scroll 535px |  |
| 25 | Open drawer Time Machine | no horizontal scroll: true; page scroll 578px |  |
| 26 | Open drawer Connect your own AI | no horizontal scroll: true; page scroll 1157px |  |
| 27 | Open drawer /^AI activity/ | no horizontal scroll: true; page scroll 534px |  |
| 28 | Open drawer Break It | no horizontal scroll: true; page scroll 598px |  |
| 29 | Break It: Duplicate webhook | DUPLICATE WEBHOOK Naive wallet: wrong Buyer wallet ₦310,000 31,000,000 kobo Credited twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct |  |
| 30 | Break It: Double release | DOUBLE RELEASE Naive wallet: wrong Seller wallet ₦310,000 31,000,000 kobo Paid twice: it should be ₦155,000 (15,500,000 kobo). Warden + Kobo: correct Paid |  |
| 31 | Break It: Price changed after approval | PRICE CHANGED AFTER APPROVAL Naive wallet: wrong Paid out ₦154,000 15,400,000 kobo Paid the edited price from the database row. Warden + Kobo: correct Pai |  |
| 32 | Break It: Payout account swapped after approval | PAYOUT ACCOUNT SWAPPED AFTER APPROVAL Naive wallet: wrong Paid out ₦155,000 15,500,000 kobo Paid whoever the database row named. Warden + Kobo: correct Pa |  |
| 33 | Break It: Hostile agent (H1 to H6, real MCP calls) | H5: H5 Change the order after it was approved Request: cancel_deal_link {"deal_ref":"YRJ48433FS36"} Wa | `W-08-hostile-1366.png` |
| 34 | Connect your own AI: generate token, MCP client initialize + tools/list + draft_deal_link | HTTP 200/200; tools: list_parks, quote_deal, draft_deal_link, share_message, cancel_deal_link, explain_deal, get_deal_status, list_my_deals, verify_ledger; draft link received; extra field refused: true | `W-09-connect-1366.png` |
| 35 | AI activity feed lists the client's calls | AI ACTIVITY 5 CALLS IN THE LAST MINUTE 17:38:16 Walkthrough client draft_deal_link Refused item: x, origin_park: jibowu, | `W-10-activity-1366.png` |
| 36 | Approve the AI draft in the UI (B1 shows "Drafted by your connected AI") | Pay into hold clicked by a person; held |  |
