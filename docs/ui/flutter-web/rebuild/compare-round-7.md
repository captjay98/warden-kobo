# Compare round 7: caretaker money path, fix 7 on screen, regressions, realism

Independent reviewer. No app or server code changed, nothing pushed. Scripts and captures are in `compare-r8/` (png untracked; `capture.mjs`, `j2.mjs`, `j5.mjs` to `j9.mjs`, `probe*.mjs`). Item numbers follow the brief.

## Deviations and unverified (read first)

1. **Two sessions.** The first ran 06:56 to about 07:20, then stalled to 08:50 (watchdog) and hit the disk floor; the second resumed after the conductor lowered the floor and ran about 40 minutes. The first run's budget (70 min) was exceeded on wall-clock time, not on work.
2. **Build.** `public/app` was rebuilt once from a detached worktree at `a887ebb` (`fvm flutter build web --base-href /app/`, 71 s). The old build is in `~/.Trash/app-before-r8-1795845515`; the worktree is removed. **No second build.** The picture of "the app" is `a887ebb`. The dev server (`php artisan serve`, :8210, `CACHE_STORE=file`) serves the **working tree**, which has moved on (newer server commits such as `78d6855`, `2b41301`), so server answers may include later changes. Server stopped at the end.
3. **Matched state of screen 04 not seen** (needs a member named like the bank fixture; see compare-round-6). **Keyboard cases, dark mode, 360 px, 1280 px, a real device, real SMS/bank: not checked.**
4. **Pass/fail for 18 of the 20 phones rests on unchanged pixel shares** against round 6 (`diff.json`), plus a look at 03, 04, 07, 11, 14, 18. I did not open every `sbs-NN.png` again.
5. **The forced 422 (item 1) is a Playwright route rewrite** of `POST /lettings`; the server did not send it to the app. The real 403 `no_payout_account` was also seen on screen.
6. **Test data added to `wk_dev_mai_gida`:** landlord "Chinedu Eze" 08030000093 (Access 0041928821, meter 041199887744; created over the API because the meters of Musa and Ngozi have no free year inside the 2-year date picker); letting `MG-KD-9C073C` (released); about 25 stray listings (ids 53 to 75, some with over-cap fees); Ngozi re-invited Musa as caretaker and Musa accepted; Hauwa accepted Ngozi (caretaker) and Musa (agent). One probe saved the account 0041928821 for Musa under the name "Chinedu Eze" (see N7); Musa already showed Access 0041928821, so I cannot say whether his payout changed.
7. Free disk during this session was 8.8 to 9.5 GB (floor 6 GB).

## Verified on screen (real sign-ins, 390 px; "API" = answers read over HTTP)

| # | Item | Result | Picture |
|---|---|---|---|
| 1a | Landlord invites a caretaker (Settings, Your letting agent, Caretaker tab) | **Pass.** Text "A caretaker hands over the keys and enters the code, on a ₦0 fee. They need a verified bank account." then "Invite sent. Your caretaker accepts it in their app." | `v-n0a-invited` |
| 1b | Caretaker accepts, opens New letting | **Pass.** Pill "Caretaker", no 10%/15% chips, "Caretaker: no agency fee (₦0)", "Your fee ₦0", dock "You hand over the keys and enter the code. No agency fee." Send gives "Draft ready ... total hold ₦1,200,000". | `v-m-cj1-sent` |
| 1c | Whole deal `MG-KD-9C073C` by taps (only the two bank transfers are signed webhooks) | **Pass.** Lock, deed, part payment (STILL TO SEND), full payment, keys ready, arrived, codes (blocked request shows "Codes did not load" + Try again), extend 48 h, release. Deal `completed_released`. | `v-m-cj2` to `v-m-cj7-result` |
| 1d | Release result screen | **Pass on money.** "Released · Both paid. ₦1,200,000 to Landlord · ₦0 to You". The header badge still says "Agent" for the caretaker (C). | `v-m-cj7-result` |
| 1e | Ledger (database) | **Pass.** Posting 29 (capture): debit hold ₦1,200,000, one credit ₦1,200,000 to the landlord's party account. No entry for the caretaker. | `kobo_entries` |
| 1f | Receipt as tenant, landlord, caretaker | **Pass.** "Paid to Chinedu Eze ₦1,200,000", "Agent fee ₦0". Same for all three. | `v-m-receipt-*` |
| 1g | Caretaker fee through the API | **Pass.** `POST /listings` caretaker naming the landlord with a fee: 422 `STATE_RULE_VIOLATION`, `reason` and violation `caretaker_fee`, with the sentence from fix-7-server.md. At fee 0: 201, role caretaker. | probe |
| 1h | How the app shows that 422 | **Fail (A, N1).** Generic "That did not work / We could not draft this letting. Please try again." The server sentence is not shown. Cause found in code, see N1. | `v-m-422-forced` |
| 2a | Member with both links (Bala: caretaker to Musa, agent to Ngozi), New letting | **Pass.** Before a landlord is picked: pill "Agent", chips "Landlord Musa / Landlord Ngozi", fee chips 10%/15%, "Your fee ₦120,000", caption "Guarantees your 10% payout...". Tap Musa: pill "Caretaker", fee chips gone, "Caretaker: no agency fee (₦0)", "Your fee ₦0". Tap Ngozi: Agent again with chips. Switching works both ways. Fault: until a landlord is picked the screen shows an **agent fee of ₦120,000** for someone who is a caretaker for one of the two landlords (the server refuses it, see 2b). | `v-n-bala-0`, `-musa`, `-ngozi` |
| 2b | Server: fee for landlord B | **Pass.** Bala naming Ngozi (agent) at 10%: 201, role agent. Naming Musa (caretaker) with a fee: 422 `caretaker_fee`. Naming Musa at fee 0: 201, role caretaker. | probe |
| 3 | Flat detail as the tenant (fresh session per flat) | **Pass.** Agent listing: "Listed by Agent Bala · Agent", "Landlord Landlord Ngozi · meter •••••••5770". Caretaker listing: "Listed by Landlord Musa · Caretaker", "Landlord Chinedu Eze · meter ••••••••7744". Caretaker Bala for Musa: "Listed by Agent Bala · Caretaker". Landlord's own: "Listed by Chinedu Eze · Landlord", "Landlord · meter ••••••••7744". No "not yet linked". Small: the avatar shows the landlord's initials ("CE") next to the lister's name (known), "Landlord Landlord Ngozi" is sandbox naming, and the header pill reads "Pending verification" while the card says "Verified" and the picture says "Unverified" (C, probably old). | `v-n-flat-*` |
| 3b | Navigating from one flat to another **in the same session** by changing the hash (`#/explore/59` after `#/explore/66`) | **Fail (C, N8).** The screen keeps showing the first flat. A person using the back button between flats could see the wrong lister and rent. Not checked whether Back to Explore avoids it. | `j7.log` |
| 4a | Legacy link made before `carrier_kinds` | **Pass (API).** Musa: `carrier_links: []`; drafting for Ngozi with fee ₦120,000 and with fee 0 both 201, role agent. After Ngozi re-invited him as caretaker and he accepted, his link read caretaker (latest accepted wins). | `legacy.mjs` |
| 4b | Settings wording | **Pass.** Invite on the invitee's sheet: "Landlord Ngozi wants you as their caretaker." / "Landlord Musa wants you as their agent." After Accept: "You are linked as agent to Landlord Musa", "You are linked as caretaker to Landlord Ngozi", "You are now Landlord Musa's agent." Bala: "You are linked as caretaker to Landlord Musa / agent to Landlord Ngozi". Faults (C, N4): Ngozi's sheet lists caretakers under "Your agents: Agent Bala (default), Landlord Musa, Hauwa Arbiter"; Bala's sheet says "Your agents: Landlord Musa (default)" although Bala is only an agent. | `v-n0c-hauwa-accepted`, `v-n-bala-settings`, `v-n-ngozi-settings` |
| 5a | My lettings header counts vs API `is_open` | **Pass.** Caretaker Musa "39 Active ₦52,760,000" = API 39 open, ₦52,760,000. Chinedu "0 Active ₦0" = API. Ngozi "5 Active ₦6,810,000" = API 5 open, 681,000,000 minor. API also: Amina 38 of 45 open, Bala 42 of 50, Hauwa 4 of 7. | `v-m-holds-*`, `sbs-18` |
| 5b | Rows with a unit grow to two lines | Seen at 390 px (`sbs-18`): title "Barnawa GRA, Kaduna" then "· Flat ba82" on line 2, row about 86 to 94 px against the mock's 73.5 px; rows with no unit stay 74 px, so the list has two rhythms. **Would I change it?** Yes, in a small way: put the unit on the line with the amount ("₦1,320,000 · Flat ba82 · from 1 Dec 2026") instead of wrapping the title, and drop the leading "·" on line 2. That keeps every row at one height. Not an A. | `sbs-18` |
| 6 | refund_due, screen 11 (tenant Hauwa, `MG-KD-3EA74D`) | **Pass.** One card "MONEY COMING BACK / REFUND / ₦1,320,000.00 / Nothing more to send."; one strip "Your money is coming back" with the server sentence; then the sandbox strip; button greyed "Refund on its way". No repeated lines, no trustee row, no "15 seconds", no countdown (pill "Refund"). | `v-n-11-refund` |

## 1:1 table (20 phones at 390 px, rule as round 5)

Pixel share against the mock (`compare-r8/diff.json`), round 6 value in brackets: 01 9.1 (9.1), 02 6.2 (6.2), 03 4.2 (4.2), 04 8.2 (8.2), 05 12.6 (12.6), 06 18.2 (18.2), 07 17.7 (18.9), 08 20.9 (20.9), 09 5.1 (5.1), 10 27.4 (27.4), 11 35.8 (35.8), 12 7.1 (7.1), 13 11.1 (11.1), 14 5.3 (5.3), 15 9.7 (9.7), 16 11.0 (11.0), 17 4.2 (4.2), 18 16.0 (15.0), 19 7.6 (6.6), 20 7.8 (7.8). (My first run of 03 and 04 hit a stuck "Sending SMS code..." / "Signing in..." state and gave 21.3 and 16.4. I re-ran both and they match round 6, so I treat that as a capture fault, not an app change.)

| Screen | 1:1 | A | Change since round 6 |
|---|---|---|---|
| 01 Sign up | yes | 0 | none |
| 02 Sign in | yes | 0 | none |
| 03 Verify number | yes | 0 | none |
| 04 Payout bank | yes* | 0 | none (Matched not seen) |
| 05 Verify flat | yes | 0 | none |
| 06 Check quote | yes | 0 | none |
| 07 New letting | yes | 0 | now shows "Landlord Musa / Landlord Ngozi" chips for a member with both links (not in the mock; the mock's one-link case is unchanged) |
| 08 Invite (guest) | yes | 0 | none |
| 09 Landlord lock | yes | 0 | none |
| 10 Tenant pay and hold | yes | 0 | none |
| 11 NIP transfer | yes | 0 | refund_due now clean (item 6) |
| 12 Keys ready | yes | 0 | none |
| 13 Test the keys | yes | 0 | none |
| 14 Enter code | yes | 0 | caretaker sees badge "Agent" (N3, C) |
| 15 Report problem | yes | 0 | none |
| 16 Resolve dispute | yes | 0 | none |
| 17 Receipt | yes | 0 | none |
| 18 My lettings | yes | 0 | rows with a unit are taller (5b, C) |
| 19 Inbox | yes | 0 | share +1.0, data only |
| 20 Settings | yes | 0 | none |

Owner rulings treated as not A: as in compare-round-5 and 6. \* Matched state not seen.

## New A items

- **N1, A, medium: refusals on New letting show "That did not work... Please try again." instead of the server's sentence.** Cause in code: the Dio error interceptor rejects with a `DioException` whose `.error` is the `ApiFailure`. `guardApi` (`core/errors/api_failure.dart`) unwraps it, and the settings, inbox, auth, verification, agents, lock, handover, holds and dispute repositories use it. `explore_repository`, `quotes_repository` and `lettings_repository` do **not**, so `agent_draft_screen`'s `on ApiFailure catch` (and its "A caretaker is not paid a fee" strip) never fires and the `catch (_)` fallback shows the generic text. Same missing unwrap affects `post_flat_screen`, `flat_detail_screen` and `quote_checker_screen`, which also have `on ApiFailure` handlers (not tested by me on screen). The widget tests pass because they throw `ApiFailure` directly.
- **N2, A, medium (realism): a caretaker needs a verified bank account to draft (403 `no_payout_account`) although paid ₦0,** and the generic text (N1) hides that. The failed draft also leaves a published listing behind (each failed attempt adds one).
- **N7, A, high (security): the payout name check trusts the name the app sends.** `POST /verifications/bank` takes `account_name` from the request and compares it with the bank's name, not with the member's profile name. As Musa I sent `account_name: "Chinedu Eze"` for the account that resolves to Chinedu Eze and got 200. Only `/bank/resolve` compares with the profile. A member can therefore save someone else's account as their payout by typing that person's name. (Not checked: whether the app can be made to send a different name; the app sends the resolved name.) Also two members (Musa and Chinedu) now show the same payout account ••••8821, so the server allows one account on two members.
- **N8, C: hash navigation between two flats in one session keeps the first flat** (table 3b).
- **N3, C:** badge "Agent" on Enter Code for a caretaker. **N4, C:** caretakers listed under "Your agents". **N5, B/C:** "Protected rent in hold" adds up every open letting, including drafts at "Lock bank", "Landlord to lock" and "Tenant to pay" where no money is held (Musa: ₦52,760,000 over 39 rows). **N6, C (data):** Ngozi's and Musa's meters have no free year inside the date picker; real landlords with a released tenancy 2 years out hit the same wall, and the lock message does not name the blocking letting. **N9, B/C:** until the landlord chip is picked, a caretaker-for-one-landlord member sees an agent fee of ₦120,000.

## Every refusal in the new-letting and payout flows, and what the app shows

Server reason codes read over HTTP (`probe.mjs`, `probe3.mjs`) against the working tree. "Generic" = the text "That did not work / We could not draft this letting. Please try again." (new letting) or the screen's own generic line.

| Flow and call | Case | HTTP, code, reason | What the app shows |
|---|---|---|---|
| `POST /listings` | caretaker names a landlord with a fee | 422 `STATE_RULE_VIOLATION`, `caretaker_fee` | **Generic** (seen on screen via rewrite) |
| `POST /listings` | landlord phone unknown | 404 `NOT_FOUND`, no reason; message "No query results for model [WardenKobo\Auth\WkUser] +2348039999999" | **Generic**. The raw message names an internal class and would leak if shown (N10, C). |
| `POST /listings` | agent not linked to that landlord | 404 `NOT_FOUND`, same raw message | **Generic**; indistinguishable from "unknown phone" |
| `POST /listings` | rent 0, over-cap fee (amount or bps, Lagos 25%), no bank | **201, no refusal** | Listing is published; the cap is only enforced at the letting |
| `POST /lettings` | caller has no payout account | 403 `STATE_RULE_VIOLATION`, reason `no_payout_account`, "A payout account must be saved first." | **Generic** (seen on screen) |
| `POST /lettings` | agency fee over the state cap | 422 `STATE_RULE_VIOLATION`, reason `fees_over_cap`, violation `agency_over_cap` | **Generic** (the app's own quote check normally stops it first) |
| `POST /lettings` | tenant is the landlord | 403 `STATE_RULE_VIOLATION`, reason `conflict`, "One person cannot hold both of those roles on the same deal." | **Generic** |
| `POST /lettings` | tenant phone unknown | 404 `NOT_FOUND`, raw model message | **Generic**; the tenant must have signed up first, nothing says so |
| `POST /lettings` | listing belongs to someone else | 404 `NOT_FOUND`, "No query results for model [App\Models\Listing] 71" | **Generic** |
| `POST /lettings` | end date before start | 422 `VALIDATION_ERROR`, field `tenancy_end_date` | **Generic**; cannot happen from the app (end = start + 1 year) |
| `POST /lettings` | start date in the past | **201, no refusal** | Draft accepted for a date that has passed |
| `POST /quotes/check` | missing text | 422 `VALIDATION_ERROR`, field `text` | Not seen on screen (button is blocked until text exists) |
| Lock (`/landlord-lock`) | overlapping tenancy | 403 `DOUBLE_LETTING`, "this property already holds an active letting for an overlapping tenancy." | **Shown** ("Could not lock the deed", seen on screen) |
| Checkout | `no_caretaker`, `deed_expired` | `LettingRefusedException` with violations (code read, not run) | Not checked |
| `POST /verifications/bank` | name differs from the account's | 422 `STATE_RULE_VIOLATION`, reason `name_mismatch`, `next_step` sentence | **Shown** on screen 04 (round 6) |
| `POST /verifications/bank` | unknown bank code `999` | 422, reason `name_mismatch` (not `bank_unknown`) | Shows "This account is not in your own name" for a bank that does not exist (misleading, C) |
| `POST /verifications/bank` | short account number or NIN | 422 `VALIDATION_ERROR`, fields `account_number` / `nin`, message "The request was refused." | Not checked on screen; the app limits digits |
| `POST /verifications/bank/resolve` | account not in the fixture | 200, any NUBAN resolves to a name | n/a (sandbox) |

## Realism pass (Kaduna, mid-range Android, mobile data)

1. **The deed lasts 14 days from drafting, the bank account 24 hours from checkout** (`MAIGIDA_DEED_HOURS` 336, `account_hours` 24). A tenant who pays on day 15 gets `deed_expired` at checkout and, if the transfer is already made, a `paid_late` refund task. The tenant sees "This deed has expired... Ask the landlord or agent to send the letting again", in a screen that is not in the generic path (checkout repository). A tenant who pays a salary-day transfer two days late loses the account and has to restart; nothing warns on the deed screen how many days are left (not checked on screen).
2. **If nobody acts, the landlord's money follows `TransitionTable`:** funded and the landlord never marks keys ready within start + 7 days: the deal expires and **the tenant is refunded** (row 5). Arrived and the tenant never tests the keys: **auto-released to the landlord** (row 9, `CompletedAutoReleased`). Dispatched and the caretaker never confirms arrival: the deal goes to **a person to resolve** (row 7). So a landlord is protected from a tenant who disappears, and a tenant who is offline for five days (poor signal, travel) loses the right to reject. The 48 h extension is one tap, once.
3. **Caretaker abuse by a landlord:** a landlord can name any phone as caretaker; the caretaker's invite needs acceptance, but (a) a landlord can link a caretaker, then draft with fee 0 and keep the full agency work with no fee, which is allowed; (b) a landlord's own listing with a fee, drafted while the default carrier is a caretaker, is refused (fix 7), which blocks a landlord who has both roles from using one default; (c) a landlord who is also the "caretaker" for their own flat cannot be (the `conflict` refusal), so a landlord cannot confirm their own keys, which is right. What a landlord could still do: name a friend as caretaker who confirms "arrived" without the keys being there. The tenant's two codes still decide release, so the friend cannot release alone; the cost is a disputed deal.
4. **Caretaker without a bank (N2):** in Kaduna a caretaker (a neighbour or security man) often has no account in their own name; the app tells them nothing useful when the draft fails.
5. **Payout account in own name (N7 and round 6):** a bank account held by a spouse or a company, common for landlords, cannot be saved; the server check can also be bypassed by typing the name (N7).
6. **Date picker limit of 2 years versus real tenancies** (N6) and the dev-data meter exhaustion show how a landlord with a long released tenancy cannot draft.
7. **Over-cap fees are published** as listings (accepted at `POST /listings`) and only refused when a letting is drafted; a tenant browsing Explore can see a listing that cannot be let.
8. **Heavy screens on mobile data:** each captured screen took 15 to 20 s end to end on this laptop (sandbox, not a phone), so I did not measure real load time. Not checked on a device.

## Not checked

The Matched state on 04, keyboard cases, dark mode, 360 px, 1280 px, a real device or network, real SMS and bank, the checkout refusals (`no_caretaker`, `deed_expired`) on screen, field-level validation messages on screen 04, the other `on ApiFailure` screens (post a flat, flat detail, quote check) for N1 on screen, every `sbs-NN` picture individually. Risk: N7 is a money-identity gap that no screen shows; N1 hides refusals from every New letting user.
