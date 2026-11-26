# Demo video script (Kiroween 2026, Warden + Kobo)

**Filming: owner, scheduled.** The shot list, voice-over and rehearsal checklist below are the finished plan; the owner films it later. Nothing here is an open blocker.

- Length: **178 s** (limit 180 s). Per-shot seconds below sum to 178, leaving 2 s of slack.
- Music: none. Use room tone or silence under the voice-over. Do not add any music track, licensed or not.
- Order: Break It first, then WaybillSafe, then InputRun (with the Hostile agent clip), then Kiro, then the close.
- Voice-over pace: about 2 to 2.7 words a second. Each line fits its shot; the word count is in the table.
- Recording: 1440 x 900 browser window, light theme, 110% zoom, no bookmarks bar, one browser profile used only for this.

## URLs

| App | URL |
|---|---|
| WaybillSafe | https://dxbgjfmwujnbl.cloudfront.net |
| InputRun | https://d3862plf5z5uoi.cloudfront.net |

Judge sign-in page (already signed in before the take): `/judge/login` on each app. The access code is never typed on camera and never appears in the recording (see the checklist).

## Real Break It numbers

Read from the apps' own Break It code on a fresh judge workspace (run locally, 19 Nov 2026; the same code the live apps run). Each figure is read back from database rows, in kobo; naira is kobo / 100.

| Scenario | App | Naive wallet (wrong) | Warden + Kobo (correct) |
|---|---|---|---|
| Duplicate webhook | WaybillSafe | Buyer wallet **₦310,000** (31,000,000 kobo). It should be ₦155,000 (15,500,000 kobo). | Held **₦155,000** (15,500,000 kobo). Second delivery "duplicate, ignored". Webhook rows 1. Ledger entries 2 before, 2 after. |
| Price changed after approval | WaybillSafe | Paid **₦154,000** (15,400,000 kobo) from the edited row. | Paid **₦0**. Check that fired: `payload`. Deal `disputed_pending_resolution`. |
| Payout account swapped after approval | WaybillSafe | Attacker wallet paid **₦155,000** (15,500,000 kobo). | Paid **₦0**. Check that fired: `payout_account`. Deal `disputed_pending_resolution`. |
| Payout account swapped after approval | InputRun | Attacker wallet paid **₦187,000** (18,700,000 kobo). | Paid **₦0**. Check that fired: `payout_account`. Deal `disputed_pending_resolution`. |

Other InputRun figures from the same run, for a retake or a cut: duplicate webhook naive ₦374,000 vs held ₦187,000; price changed naive paid ₦186,000 vs ₦0 (`payload`).

Ledger entry counts in the "after" rows depend on which scenarios ran earlier in the same workspace (2, then 4, then 6 when run in the order above). Run the three scenarios **in the order shown in the shot list on a fresh account**, or do not read the entry counts aloud. The video reads only the naira figures and the check names.

Double release is not in the video (it needs two overlapping requests). The Hostile agent is in the video as a short live clip (H1, after I3): the console's Break It drawer runs it for the judge, with no AI access of their own needed. **Figure to confirm at rehearsal:** the ₦374,000 on the naive side is two payments of ₦187,000 to the attacker wallet (the InputRun Hostile agent test asserts only that the attacker's balance is above ₦187,000, so no recorded run states ₦374,000). Read the figure off the drawer in the rehearsal; if it differs, say the number the drawer shows. Warden + Kobo pays ₦0 and the deal goes to a person.

## Seeded data to use

- **WaybillSafe, fresh judge account.** A new judge workspace is created with a funded sample deal: "Sample parcel", item ₦150,000 plus driver fee ₦5,000 (total ₦155,000), Jibowu to Kawo, already approved (`SandboxAccountsSeeder`). Break It makes its own ₦150,000 + ₦5,000 deal, so it does not depend on this one. The end-to-end run (W1 to W6) creates a **new** deal: item "Phone charger box", price 150000, driver fee 5000, origin Jibowu, destination Kawo, driver left on the default, so the total reads ₦155,000.
- **InputRun, fresh judge account.** A funded sample order: 10 bags of layer feed from Kano Feed Mill, ₦187,000 with standard delivery (`SampleSeeder`). Break It makes its own copy. The request typed in I1 is the placeholder text of the field: "10 bags of layer feed under ₦190,000". The Kano Feed Mill offer is ₦187,000, ₦3,000 under the limit.
- Use **two** judge accounts per app, one for rehearsal and one for the take, so the take starts from the untouched seeded state. Each app takes up to 200 judge accounts.
- The catalog is the "Sample Feed Mill Catalog". Say "sample" when naming the mill.

## Shot list

Rows are in filming order. `Seconds` sums to 178 (arithmetic below the table). Click paths use the exact on-screen labels.

| ID | Start | Seconds | Screen | Click path |
|---|---|---|---|---|
| B1 | 0:00 | 6 | WaybillSafe judge console, Break It drawer closed | Open `https://dxbgjfmwujnbl.cloudfront.net` (redirects a signed-in judge to `/console`). Click **Break It** in the bottom bar. |
| B2 | 0:06 | 14 | Break It, Duplicate webhook | Click **Duplicate webhook**. Hold on the two columns "Naive wallet: wrong" ₦310,000 and "Warden + Kobo: correct" ₦155,000, then the line "Second delivery: duplicate, ignored". |
| B3 | 0:20 | 11 | Break It, Price changed | Click **Price changed after approval**. Hold on naive ₦154,000 vs ₦0 and "Check that fired: payload". |
| B4 | 0:31 | 11 | Break It, Payout swapped | Click **Payout account swapped after approval**. Hold on naive ₦155,000 vs ₦0 and "Check that fired: payout_account". |
| W1 | 0:42 | 6 | WaybillSafe, create a deal | Click **Break It** to close the drawer. Click **New deal** (top of the console, goes to `/deals/new`). Fill What are you selling? "Phone charger box", Price (₦) 150000, Motor Park Driver fee (₦) 5000, Hand it to a driver at Jibowu, Buyer collects at Kawo. Click **Create deal link**. Pre-fill nothing but the typing; keep the cursor moving. |
| W2 | 0:48 | 6 | WaybillSafe, buyer approves the exact terms | Back on `/console`, click the **Buyer** tab. Hold on the terms and the fingerprint, then click **Pay ₦155,000 into hold**. |
| W3 | 0:54 | 5 | WaybillSafe, dispatch | Click the **Chat vendor** tab. Before the take, with the take account signed in, open this tab and fill the form: choose a small waybill-ticket JPEG or PNG with **Choose photo** and wait for "Chosen: ...", tick **The parcel is sealed**, type an 11-digit driver phone such as 08012345678. On camera, only click **Record dispatch** (5 s). The voice-over claims nothing about uploading or typing; the form is real, only filled early to fit the time. |
| W4 | 0:59 | 3 | WaybillSafe, arrive | Click the **Motor Park Driver** tab. Click **Log arrival at Kawo**. |
| W5 | 1:02 | 10 | WaybillSafe, reveal the code | Click the **Buyer** tab. Click **Show my codes**. Hold on the Release Code and the Reject Code (the cards, and the "Buyer's codes, shown in this browser tab only" bar under the panel). |
| W6 | 1:12 | 11 | WaybillSafe, release | Click the **Motor Park Driver** tab. Tap the four Release Code digits on the keypad, then the check button (Enter code). Hold on the completed state and the Ledger tape. |
| I1 | 1:23 | 10 | InputRun, farmer asks the agent | Open `https://d3862plf5z5uoi.cloudfront.net` (to `/console`). Click **New order** (goes to `/chat`). In the request box type "10 bags of layer feed under ₦190,000". Click **Ask the agent**. Hold on the drafted order card, ₦187,000. |
| I2 | 1:33 | 9 | InputRun, exact-order approval | On `/chat`, click **Open the order** (the button under the agent's reply; it opens the approval page). Hold on the "Sample Feed Mill Catalog" label, the Deal fingerprint and "You're agreeing to exactly this order." Click **Approve this exact order**; the page changes to "Your ₦187,000 is held". Then go to `/console` for I3. |
| I3 | 1:42 | 13 | InputRun, payout swap blocked at Warden | Click **Break It**, then **Payout account swapped after approval**. Hold on naive ₦187,000 vs ₦0 and "Check that fired: payout_account". |
| H1 | 1:55 | 11 | InputRun, Hostile agent (live clip) | Click **Break It** (already open from I3), then **Hostile agent**. Hold on the result "Hostile agent: where the money ended up": the naive side (attacker wallet ₦374,000, to confirm at rehearsal) against Warden + Kobo ₦0. Start the clip on the click, cut it to 11 s. |
| I4 | 2:06 | 16 | InputRun, MCP connect | Click **Break It** to close it, then **Connect your own AI**. Name the connection "demo agent", click **Generate token**, then scroll to the **Kiro** snippet. Cut to Kiro with `WK_MCP_TOKEN` already set and the pasted snippet; ask "compare offers for 10 bags of layer feed". Cut back, click **AI activity** and hold on the call count. |
| K1 | 2:22 | 7 | Editor, `.kiro` folder | Show the file tree: `.kiro/steering/`, `.kiro/specs/warden-kobo/` (requirements.md, design.md, tasks.md), `.kiro/hooks/`. |
| K2 | 2:29 | 7 | Editor, tests | Open `packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php`, then `tests/Support/Gen.php`. Hold on "P1 (ledger part)" and "P2 (idempotency)". |
| K3 | 2:36 | 6 | Editor, draft-only MCP | Open `.kiro/hooks/mcp-draft-only.json`, then `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php`. |
| C1 | 2:42 | 16 | WaybillSafe `/about`, then end card | Open `https://dxbgjfmwujnbl.cloudfront.net/about` and hold on the demo-honesty text; cut to the end card (title, both URLs, "MIT licence"). Last 8 s are the closing line over the end card. |

Timing arithmetic (old W1-W4 were 9+9+7+6 = 31 s; now 6+6+5+3 = 20 s, 11 s saved, and H1 takes exactly those 11 s):

- Break It, WaybillSafe (B1-B4): 6+14+11+11 = 42
- WaybillSafe flow (W1-W6): 6+6+5+3+10+11 = 41
- InputRun and Hostile agent (I1-I3, H1, I4): 10+9+13+11+16 = 59
- Kiro (K1-K3): 7+7+6 = 20
- Close (C1): 16
- Total: 42 + 41 + 59 + 20 + 16 = **178 s** (limit 180 s, 2 s slack). Check by start times: C1 starts 2:42 (162 s) and runs 16 s, ending at 2:58 = 178 s.

W3 and W4 are tight: fill the photo and phone fields before the take (see W3) so the shot shows only the **Record dispatch** click, and cut any wait for "Chosen: ..." in the edit rather than extending the shot.

## Voice-over

Read plainly. Do not read codes, tokens or the access code aloud. "Naive wallet" is the deliberately wrong wallet in Break It.

| ID | Seconds | Words | Voice-over |
|---|---|---|---|
| B1 | 6 | 15 | "Money apps fail quietly. So let's break this one, on two wallets side by side." |
| B2 | 14 | 35 | "First, the same payment notice arrives twice. The naive wallet credits it twice: three hundred and ten thousand naira, on a hundred and fifty-five thousand deal. Warden and Kobo holds one hundred fifty-five thousand, once." |
| B3 | 11 | 25 | "Next, the price is edited after the buyer approved. The naive wallet pays the new price. Warden re-checks the exact approved terms, and pays nothing." |
| B4 | 11 | 27 | "Last, the payout account is swapped. The naive wallet pays the attacker one hundred and fifty-five thousand naira. Warden pays zero, and a person looks at it." |
| W1 | 6 | 14 | "Now the real flow, WaybillSafe. A vendor creates a deal: price, and driver fee." |
| W2 | 6 | 17 | "The buyer sees the exact terms. Paying moves the money into a hold, not to the vendor." |
| W3 | 5 | 9 | "The vendor records dispatch to the motor park driver." |
| W4 | 3 | 4 | "The driver logs arrival." |
| W5 | 10 | 18 | "At the park the buyer reveals two codes: one to release the money, one to reject the parcel." |
| W6 | 11 | 19 | "The driver enters the release code. The hold pays out exactly once, and the ledger tape shows every kobo." |
| I1 | 10 | 24 | "InputRun is the same rule for an AI agent. A farmer asks for ten bags of layer feed under one hundred ninety thousand naira." |
| I2 | 9 | 22 | "The agent drafts the order from a sample catalog. Only the farmer can approve this exact order. The agent has no button." |
| I3 | 13 | 32 | "Now someone swaps the mill's payout account after approval. The naive wallet pays one hundred eighty-seven thousand naira to the attacker. Warden blocks it at the payout account check, and pays nothing." |
| H1 | 11 | 27 | "Now a hostile AI agent tries to approve and pay itself. The naive server pays the attacker three hundred seventy-four thousand naira. Warden and Kobo pays zero." |
| I4 | 16 | 41 | "Connect your own AI over MCP: name it, generate a token, paste the snippet into Kiro. Ask it to compare offers, and the call shows up in AI activity. Your AI can draft. Only you can approve. Only Warden can pay." |
| K1 | 7 | 16 | "Built with Kiro. Steering files hold the money rules. A spec holds requirements, design and tasks." |
| K2 | 7 | 17 | "Property tests check the ledger and idempotency over random operations, with a printed seed on any failure." |
| K3 | 6 | 15 | "A hook blocks any MCP code that could approve or pay. A test proves it." |
| C1 | 16 | 32 | "Everything runs on a sandbox processor. No real money moves, and disputes are decided by a person. Warden and Kobo: open source, MIT. Money moves only when the exact approved thing happens." |

Word counts were recounted by script on 25 Nov (whitespace-separated words of each quoted line; total 409 words over 178 s, about 2.3 words a second, within the 2 to 2.7 pace). They are for pacing. If a line runs long in rehearsal, cut words, never speed up the voice. Do not add claims to the Kiro lines beyond those in the next section.

## Kiro segment: what each line rests on

Only these claims are made, and each is backed by a file in this repo.

| Line | Claim | Backing file |
|---|---|---|
| K1 | Steering holds the money rules | `.kiro/steering/money.md` (also `boundary.md`, `mcp.md`, `roles.md`, `product.md`, `structure.md`, `tech.md`, `ui.md`) |
| K1 | A spec holds requirements, design and tasks | `.kiro/specs/warden-kobo/requirements.md`, `design.md`, `tasks.md` |
| K2 | Property tests over random operations, a seed printed on failure | `packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php` (P1, P2), `EscrowPropertiesTest.php` (P1, P4, P9), `tests/Support/Gen.php` (seeded generators; the seed is in the failure message) |
| K3 | A hook blocks a write that lets an MCP tool approve or pay | `.kiro/hooks/mcp-draft-only.json` (a PreToolUse hook on writes, runs `.kiro/hooks/scripts/mcp-draft-only.php`) |
| K3 | A test proves the MCP door is draft-only | `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php` |
| I4 | The `warden` MCP server is configured for Kiro | `.kiro/settings/mcp.json` |

Do not say a number of hooks, tests or tasks on camera; those change. Do not claim a Kiro feature that is not in this table.

## Rehearsal checklist

Do these on two separate days if you can; the second is a dry run of the whole script against the stopwatch.

**Accounts and data (the day before)**
- [ ] WaybillSafe: create two judge accounts (one rehearsal, one for the take) with the same name and password. The access code is entered off camera and is never saved in a file in this repo.
- [ ] InputRun: the same two accounts.
- [ ] In the browser profile for filming, sign in to the take account of each app, and confirm each lands on `/console` with a funded sample deal or order.
- [ ] Wake the database: open both apps and load `/console` once. The first request after a quiet spell can take about 20 seconds. Do the same two minutes before the take.
- [ ] Confirm the take account is untouched: no Break It run, no extra deals. If Break It was run, use the other account.

**Screen and sound**
- [ ] 1440 x 900 window, 110% zoom, light theme, notifications off, bookmarks bar and extensions hidden.
- [ ] Clear the clipboard, close password managers, and make sure no tab shows the access code, the testing instructions, or the `/judge/signup` form.
- [ ] Quiet room. Record the voice-over as a separate track so lines can be retaken. No music anywhere.

**Per-shot checks**
- [ ] B2 to B4: run in this order on a fresh account; confirm the figures match the table above (₦310,000 / ₦155,000; ₦154,000 / ₦0; ₦155,000 / ₦0) and that the check names read `payload` and `payout_account`.
- [ ] W1: the form total reads ₦155,000 before you click **Create deal link**.
- [ ] W5 and W6: the code is read from the screen, never from a log or a note. After the take, the codes are throwaway sandbox values.
- [ ] I1: if the agent reply is slower than 3 s, cut the wait in the edit rather than speeding up the video.
- [ ] I3: Break It on InputRun shows naive ₦187,000 and Warden ₦0.
- [ ] H1: run Hostile agent on InputRun on the take account and read the naive attacker balance off the drawer. If it is not ₦374,000, change the voice-over and the shot row to the number shown. The drawer deletes its own tokens when it finishes; confirm "tokens left" reads 0 and keep the claim to "a hostile AI agent" (it is a scripted client, not a model).
- [ ] I4: before the take, set `WK_MCP_TOKEN` in the terminal Kiro will run in and put the `warden` snippet from the Kiro tab of the drawer in `.kiro/settings/mcp.json` on a scratch copy. The token is shown once, so generate it for the cut-in right after the on-camera one; revoke both with **Revoke token** after filming.
- [ ] I4: the Kiro tool call used is `compare_offers`. Confirm it appears under **AI activity** on the console.
- [ ] K1 to K3: open the files listed in the Kiro table; every file named must exist at the path shown. Run `php .kiro/hooks/tests/run.php` once to be sure the hooks are green; do not film a red run.

**Timing**
- [ ] Time every shot with a stopwatch against the table; the whole take must be 178 s or less. If over, shorten the holds, not the Kiro segment.
- [ ] Confirm the exported video length is under 3:00 (180 s) before uploading.
- [ ] No on-screen text claims anything the "What is real and what is not" list in `docs/devpost-testing.md` denies (no live Paystack, simulated SMS, sample catalog, disputes decided by a person).

**After the take**
- [ ] Revoke the connection tokens made for I4.
- [ ] Upload the video as a public or unlisted link and put the link in the Devpost entry (owner step).
