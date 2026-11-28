# Compare round 7: caretaker money path and fix 7 (PARTIAL)

Independent reviewer. No app or server code changed, nothing pushed. Captures and scripts: `compare-r8/` (png untracked).

## Deviations and unverified (read first)

1. **This report is partial.** I stopped at about 07:20 of a 70 min budget, then the session stalled until 08:50 (watchdog), well past the budget. Free disk was **13 GB at 08:50, under the 15 GB floor** (it was 42 GB at 06:56; my build and captures are under 1 GB, the drop is from something else). I stopped all captures and the dev server.
2. **Not done:** item 2 on screen (mixed agent + caretaker member, chip switching; only the server side was seen, see below), item 3 flat detail screens (only API `listed_by` seen), item 4 invite wording on Bala's and Ngozi's sheets (seen only partly), item 5 header counts on screen (counted through the API only), item 6 refund_due screen 11, item 7 the 20-phone re-compare, item 8 realism pass (notes below are from what I saw, not a full pass).
3. Build: `public/app` rebuilt once from detached worktree at `a887ebb` (`fvm flutter build web --base-href /app/`, 71 s, `TMPDIR=.tmp/t8`); old build moved to `~/.Trash/app-before-r8-1795845515`; worktree removed and pruned. Dev server on :8210 (`CACHE_STORE=file`) stopped.
4. **Test data added to `wk_dev_mai_gida`:** new landlord "Chinedu Eze" (08030000093, Access bank 0041928821 locked, meter 041199887744, created over the API because Musa's and Ngozi's meters have no free year inside the 2-year date picker); letting `MG-KD-9C073C` (released); stray listings 53 to 59; Ngozi invited Musa as caretaker (Musa's old Ngozi link is now a caretaker link); Hauwa accepted Ngozi (caretaker) and Musa (agent) invites; draft `MG-KD-10BE5F` declined. The 422 was forced by Playwright route rewrite of `POST /lettings` (the server did not send it to the app).

## Verified on screen (real sign-ins, 390 px)

| # | Item | Result | Picture |
|---|---|---|---|
| 1a | Landlord invites caretaker in Settings, Caretaker tab | Pass. Tab text "A caretaker hands over the keys and enters the code, on a ₦0 fee." "Invite sent. Your caretaker accepts it in their app." | `v-n0a-invited.png`, `v-m-cj0a-invited.png` |
| 1b | Caretaker accepts, then New letting | Pass. Pill "Caretaker", no 10/15% chips, "Caretaker: no agency fee (₦0)", "Your fee ₦0", dock "You hand over the keys and enter the code. No agency fee." After send: "Draft ready, total hold ₦1,200,000". | `v-m-cj1-sent.png` |
| 1c | Full run, all taps in the app except the two bank transfers (signed webhooks) | Pass. Lock, deed, part payment (STILL TO SEND), full payment, keys ready, arrived, codes (blocked-request retry also seen), extend 48 h, release. Deal `completed_released`. | `v-m-cj2..cj7*.png` |
| 1d | Release result screen | Pass. "Released · Both paid. ₦1,200,000 to Landlord · ₦0 to You". Its header badge still reads **"Agent"** for the caretaker (small, C). | `v-m-cj7-result.png` |
| 1e | Ledger (database) | Pass. Capture posting 29: debit hold ₦1,200,000, one credit ₦1,200,000 to the landlord's party account, no entry for the caretaker. | `kobo_entries` posting 29 |
| 1f | Receipt, as tenant, landlord, caretaker | Pass. "Paid to Chinedu Eze ₦1,200,000", "Agent fee ₦0", "Year-2 renewal: ₦0 agent fee". Same for all three. | `v-m-receipt-*.png` |
| 1g | Caretaker fee over the API | Pass. `POST /listings` by the caretaker naming the landlord with fee ₦120,000: **422** `STATE_RULE_VIOLATION`, `caretaker_fee`, sentence as in fix-7-server.md. Same call at fee 0: 201, `verified.role` caretaker, `listed_by` `{Landlord Musa, caretaker}`. | log |
| 1h | How the app shows that 422 (route rewrite of `POST /lettings`) | **Fail, A.** Screen shows the generic "That did not work / We could not draft this letting. Please try again." The `violations[0].message` is not shown, although fix-7-flutter.md says it is (covered by a widget test only). A real caretaker cannot reach this from the UI (fee is sent as 0), but the same generic text appears for any refusal, see N1. | `v-m-422-forced.png` |
| 4a | Legacy link (made before `carrier_kinds`) | Pass on API. Musa had `carrier_links: []`, and drafting for Ngozi with fee ₦120,000 and with fee 0 both gave 201 with role **agent**. Re-inviting him as caretaker (Settings, then Accept) turned the link into a caretaker link (`carrier_links` now caretaker). | `legacy.mjs` |
| 4b | Invite wording on Hauwa's sheet | Pass. "Landlord Ngozi wants you as their caretaker." and "Landlord Musa wants you as their agent."; after Accept "You are linked as agent to Landlord Musa / caretaker to Landlord Ngozi", "You are now Landlord Musa's agent." | `v-n0c-hauwa-accepted.png`, `v-n0b-hauwa-sheet-before.png` |
| 5 | My lettings header vs API `is_open` | Pass by count. Caretaker Musa header "39 Active, ₦52,760,000" equals the API (39 open, ₦52,760,000). Landlord Chinedu "0 Active, ₦0" equals the API (1 letting, closed). API for others: Amina 38 open of 45, Bala 42 of 50, Ngozi 5 of 7, Hauwa 4 of 7. | `v-m-holds-*.png`, `cnt.mjs` |
| 2 (server only) | Member with agent (landlord A) and caretaker (landlord B) links | `/me` for Bala and Hauwa lists both kinds. The fee refusal for B was not re-run by me; it is covered by fix-7b-server.md tests. UI chips: Hauwa's New letting (agent for Musa, caretaker for Ngozi) was seen once with chips "Landlord Musa / Landlord Ngozi", fee chips 10%/15% and caption "Guarantees your 10% payout..." before a landlord is picked; switching not seen. | `v-n1-new-both-links.png` |

## 1:1 table

Not run in this round. The last 20-phone result is `compare-round-6.md` (20 of 20, no A). Fix 7 touched screens 07, 11, 14, 18, 20 and flat detail, so a re-run is still needed.

## New A items

- **N1, A, medium: any refusal on New letting shows the same "That did not work... Please try again."** Real refusals seen: `no_payout_account` (403, "A payout account must be saved first.") for a caretaker without a bank, and the forced `caretaker_fee` 422. The server sentence is never shown, so the user cannot tell they need a bank. Also a failed draft still leaves a published listing behind (listing 54 created, letting refused).
- **N2, A, medium (realism): a caretaker needs a verified bank account to draft at all** (403 `no_payout_account`), although the Caretaker tab says only that they "need a verified bank account" and a caretaker is paid ₦0. In the sandbox the bank name check passes only for the fixture name behind the account number, so an invented member cannot save a bank.
- **N3, C: the release result screen's header badge says "Agent" for a caretaker.**
- **N4, C: Settings lists a caretaker under "Your agents"** (Ngozi's sheet: "Your agents: Agent Bala (default), Landlord Musa, Hauwa Arbiter").
- **N5, B/C: "Protected rent in hold" sums every open letting**, including drafts at "Lock bank" or "Tenant to pay" where nothing is held (Musa: ₦52,760,000 over 39 rows, most unfunded).
- **N6, C: dev data: Ngozi's and Musa's meters have no free year inside the date picker** (2-year limit versus released lettings in 2028 and 2033), so I created a third landlord.

## Realism notes (from what I saw, not a full pass)

- The 14-day deed lock vs a tenant who pays later, and what happens to the landlord's money when nobody acts: **not checked.**
- Caretaker abuse: nothing stops a landlord from naming a stranger as caretaker; the caretaker then holds the release code keypad. The tenant's codes still decide release, so the caretaker cannot release alone. Not tested further.
- The sandbox name check, the 2-year picker and the 90 s webhooks are simulations; none proves a real bank or SMS.

## Not checked

Items 2 (chips switching), 3, 6, 7 and most of 8 as listed above; dark mode, 360 px, real device. Risk: item 7 (regressions) is unreviewed for fix 7.
