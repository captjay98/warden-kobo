# Compare round 6: fix round 6 verified on screen, 20-phone regression pass, caretaker journey

Independent review (file name follows the brief; pictures and scripts are in `compare-r7/`, untracked). I wrote none of the screens. No app or server code changed, nothing pushed.

## Deviations and unverified (read first)

1. **Build.** `public/app` rebuilt once from committed HEAD `0c21600` (detached worktree `.tmp/r7-wt`, `fvm flutter build web --base-href /app/`, 57 s, `TMPDIR=.tmp/t7`). Old build is in `~/.Trash/app-before-r7-<epoch>`. Worktree removed and pruned. Dev server :8210 (`CACHE_STORE=file`) is stopped (no listener). Free disk about 47 GB.
2. **Screen 04 Matched state: not seen.** How the sandbox decides: `BankIdentityService` looks up an account name for the NUBAN (a fixed fixture, `0041928821` is "Alhaji Musa Bello") and `NameMatcher::matches(accountName, memberName)` compares it with the signed-in member's name (ignores titles, case, order). I ran it: "Musa Bello" matches, but every seeded member does not ("Landlord Musa", "Hauwa Arbiter", "Agent Bala", "Landlord Ngozi", "Tenant Amina" all no). So the Matched state needs a member signed up as "Musa Bello"; I did not create one (sign-up is outside this brief). Only the mismatch state was seen.
3. **Keyboard cases not verifiable here.** Headless Chromium has no soft keyboard, so the Explore "dock with keyboard" case could not be shown on screen. Explore has no text field; the only one near it is in the Filters sheet. I captured the Filters sheet (`v-filters-sheet.png`, `v-filters-typed.png`, desktop typing, no keyboard inset). Only the unit tests from fix 6 cover the keyboard.
4. **Not checked:** real device, 360 px, dark mode, 1280 px, a real network cut (I blocked one request in Playwright), real SMS and real bank. The 20-phone pass looked at every pair image; the diff percentages in `compare-r7/diff.json` are not a verdict.
5. **Test data added** to `wk_dev_mai_gida`: listings 41 to 46, lettings `MG-KD-C9CD41` (part-paid), `MG-KD-3EA74D` (refund_due), `MG-KD-F71B9D` (paid in full, took the flat), `MG-KD-BF81A2`/`MG-KD-076913` (two drafts refused at lock), `MG-KD-8BF46D` (draft refused at lock), `MG-KD-EAF363` (caretaker journey, `completed_released`), one caretaker link Ngozi to Musa, and an earlier Musa to Ngozi link. Test data only.
6. The earlier `MG-KD-8BF46D` lock was refused `DOUBLE_LETTING` because Musa's meter has paid lettings for 2027-01-01..2029-12-31 and 2029-12-04..2030-12-04 (checked in the DB). The date picker only allows two years ahead, so **Musa's meter has no free tenancy window left**; I ran the caretaker journey with Ngozi as landlord and Musa as caretaker instead.
7. Screens 01 and 03 were looked at only through the pair images and diff percentages (9.1 and 4.2), no new check.
8. Interrupted nothing; the work took about 25 minutes of the 80.

## Headline

- **Fix 6 works on screen** for items 1 (money state), 2 (mismatch), 3 (picture), 5 (date), 6 (codes retry), 7 (pickup sentence, no 48 h copy, sign-in strip, caretaker sheet).
- **New A items:** N1 (flat detail contradicts itself for agent and caretaker listings), N2 (caretaker pays a 10% fee, ₦120,000). N3 to N5 are small.
- **20 of 20 phones are 1:1** under the round-5 rule (no A in the phone comparison). The new A items come from states the 20 phones do not show.

## Verified on screen (real signed-in captures, 390 px)

| # | Item | Result | Picture |
|---|---|---|---|
| 1a | Screen 11, part payment | **Pass.** Card "STILL TO SEND ₦792,000.00", "Total ₦1,320,000.00", strip "₦528,000 received, send ₦792,000 more", button "I have sent ₦792,000". No error wall. Flat is not taken here, so this one is the easy case. | `v-11-part.png` |
| 1b | Screen 11, refund_due (flat taken after paying: B part-pays, A pays in full, B pays the rest, webhook answers `double_letting`) | **Pass, F1 from round 5 is closed.** Card "MONEY COMING BACK · REFUND", "₦1,320,000.00", "Nothing more to send."; row "Your money is coming back"; row "₦1,320,000 could not be used because another tenancy now holds the flat. All of it will be returned to you."; button greyed "Refund on its way". Small faults: **N3** the sentence "Nothing more to send" is shown twice and "We told you in your inbox as well." twice (card plus two rows); the "Held in licensed trustee partner account / confirms in ~15 seconds" row still shows on a refund; the countdown pill still shows "23h 58m" on a closed account. | `v-11-refund.png` |
| 1c | The tenant's My lettings after refund_due | Row chip "Money coming back" (fits, 2 lines). The header still counts the refunded letting in "6 Active" and in "Protected rent in hold" (₦7,920,000). **N4** (C): a refunded or done letting counted as active and held. | `v-11-refund-holds.png` |
| 2 | Screen 04 mismatch | **Pass.** Avatar "CE" red, chip "Not your name" red (was green), account line "Access Bank · 0041928821" on one row, red "Name check: mismatch" then the sentence "This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves.", then the NIN field. Spacing: the sentence is 8 px above "11-digit NIN"; the label sits tight but not flush. After Save the red line "Enter your 11-digit NIN to save this account." shows. Matched: not seen (deviation 2). | `v-04-picked.png`, `v-04-saved.png` |
| 3 | Flat detail picture and strip | **Pass.** Full house, sun and door visible; the glass strip ("2 beds / Kaduna / Unverified") is a thin bar at the bottom of the 118 px picture. | `v-flat-landlord.png` |
| 3b | "Listed by" wording, landlord listing (role `landlord`) | Reads "Landlord Musa · Landlord · meter ••••••9310 · Verified". Good. | `v-flat-landlord.png` |
| 3c | Agent listing (role `agent`) and caretaker listing (role `caretaker`, agent posting at ₦0 fee) | **Fail, N1 (A).** Both read "**Listed by Landlord Musa**" and "**Landlord not yet linked** · meter ••••••9310". The name shown is the landlord's, the sentence says the landlord is not linked. The agent's or caretaker's own name appears nowhere. The caretaker listing reads word for word like the agent listing, so the role word "caretaker" never reaches the tenant. | `v-flat-agent.png`, `v-flat-caretaker.png` |
| 4 | My lettings rows, tenant, landlord, agent | **Mostly pass.** Unit shows when the listing has one ("Barnawa GRA, Kaduna · Flat b24c", "Maitama, Abuja · Flat B", "Flat 2786"). Start date day-first ("from 17 Nov 2097"). Chips fit at 390 px: the 8 new short labels wrap to at most 2 lines and are never cut. Row pitch 74 px (mock 73.5). Fault: **N5 (C)** a long place plus unit is cut with "..." and hides the unit ("Barnawa GRA, Kaduna ..." for the Flat b24c neighbour). Rows with no unit look identical apart from the date. The agent's list shows "Lock bank" on a row (a landlord action) once (letting from 28 Nov 2026), not explained; the tenant list never does. | `v-rows-tenant.png`, `v-rows-agent.png`, `sbs-18.png` |
| 5 | Date picker | **Pass.** Typed `04/05/2027`; the field reads "Tenancy starts: 4 May 2027" and "Runs one year, to 3 May 2028." (also `14/10/2028` shows "14 Oct 2028" in the journey). | `v-date-typed.png`, `v-date-chosen.png` |
| 6 | Codes screen with `/codes/reveal` blocked | **Pass.** Panel "Codes did not load / Codes need a connection. Move to a place with signal and try again." and button "Try again" (it fails again while blocked, as it should). Note: the "Extend by 48 hours" button and the three checks stay live above the failed panel. | `v-cj6-blocked.png`, `v-cj6-blocked-retry.png` |
| 7a | Caretaker sheet and nav | **Pass.** The sheet sits above the bottom nav; the nav is not visible under it. | `v-caretaker-sheet.png` |
| 7b | Explore dock, no keyboard | Dock (Post a flat, WhatsApp quote) sits at y 460 to 600 with an empty band of about 110 px between it and the nav. Identical in round 5 (`compare-r6/v-E1-explore.png`), so not a regression; I could not tell if the band is meant. With keyboard: not verifiable (deviation 3). | `v-explore-nokb.png` |
| 7c | Sign-in without biometric strip | The card is shorter (ends 15 px lower than the mock's row would); no strip. The mock still has the strip, so the diff grew. | `v-signin.png`, `sbs-02.png` |
| 7d | Pickup window card | Server sentence "Pick up by Sun 29 Nov, 8:13 pm (Lagos time)" and "1 day 14 h left"; only the button says 48 hours. Keys Ready (12) now reads "The tenant tests the keys and releases within the pickup window." No "48h after arrival" copy left on 12, 13 or 14. | `sbs-12.png`, `sbs-13.png`, `sbs-14.png` |
| 7e | Caretaker invite, as seen by the caretaker | The landlord's invite on the caretaker's Settings sheet reads "Landlord Musa wants you as their letting agent." plus Accept. The word caretaker is gone (**N6**, C). The sheet also shows the caretaker's own "Linked: Agent Bala (default)", which is Ngozi's own agent link and confuses the two roles. | `v-cj-0c-ngozi-sheet.png` |

## 1:1 table (20 phones, 390 px, rule as round 5)

Pixel share (`diff.json`): 01 9.1, 02 6.2, 03 4.2, 04 8.2, 05 12.6, 06 18.2, 07 18.9, 08 20.9, 09 5.1, 10 27.4, 11 35.8, 12 7.1, 13 11.1, 14 5.3, 15 9.7, 16 11.0, 17 4.2, 18 15.0, 19 6.6, 20 7.8. High numbers are data and layout in the mock and the known C items.

| Screen | 1:1 | A | Changed since round 5 |
|---|---|---|---|
| 01 Sign up | yes | 0 | none seen |
| 02 Sign in | yes | 0 | biometric strip gone (mock still has it, C) |
| 03 Verify number | yes | 0 | none seen |
| 04 Payout bank | yes* | 0 | mismatch state fixed; Matched not seen |
| 05 Verify flat | yes | 0 | none |
| 06 Check quote | yes | 0 | none |
| 07 New letting | yes | 0 | none (but see N2 for the caretaker) |
| 08 Invite (guest) | yes | 0 | none |
| 09 Landlord lock | yes | 0 | none |
| 10 Tenant pay and hold | yes | 0 | none (picture 118 px, "In plain words" row is C) |
| 11 NIP transfer | yes (part-paid and refund_due seen) | 0 | money state shows; N3 repeats |
| 12 Keys ready | yes | 0 | copy no longer says 48 h |
| 13 Test the keys | yes | 0 | window card shows the server sentence |
| 14 Enter code | yes | 0 | copy no longer says 48 h |
| 15 Report problem | yes | 0 | none |
| 16 Resolve dispute | yes | 0 | none |
| 17 Receipt | yes | 0 | none |
| 18 My lettings | yes | 0 | unit, day-first date, chips (N5, N4) |
| 19 Inbox | yes | 0 | none |
| 20 Settings | yes | 0 | none |

Owner rulings treated as not A: 3 proof paths on 05, Copy buttons and no fee total on 08, release/reject switch on 14, Lagos total 3,000,000, Filters sheet, Explore text rows, password at sign-up, agent-link rows on Settings. \* Matched state not seen.

## New A items (severity)

- **N1, A, medium: flat detail contradicts itself for agent and caretaker listings.** "Listed by Landlord Musa" with "Landlord not yet linked" beside the same landlord's meter. The tenant cannot tell who they deal with. Cause is in the screen (shows `landlord_name` under "Listed by"); the role word "caretaker" is never shown.
- **N2, A, high (real money): the caretaker path pays a fee.** The Settings sheet says a caretaker "hands over the keys and enters the code, on a ₦0 fee". In the journey the caretaker (Musa) used the same New letting screen as an agent: "Agent" badge, "Your fee ₦120,000" at 10% (chips 10% / 15% / + Caution, no ₦0), and the result screen paid "₦1,200,000 to Landlord · ₦120,000 to You". So a linked caretaker can earn the full agent fee. The server's role rule (fee 0 = caretaker, fee above 0 = agent) means a caretaker who drafts with 10% becomes an agent. Also an agent who lists at ₦0 shows as "caretaker" (listing 46).
- **N3, C, small:** refund_due screen repeats "Nothing more to send" and the inbox line, and keeps a trustee strip and a 23h countdown.
- **N4, C, small:** "N Active" and "Protected rent in hold" include Done and refunded lettings (tenant 34 Active, ₦46,970,000 held, with Done rows in the list).
- **N5, C, small:** place plus unit is cut with "..." at 390 px; the unit can be the cut part.
- **N6, C, small:** caretaker invites read as agent invites.

## Journey: landlord links a caretaker (letting `MG-KD-EAF363`, clicked in the app UI)

Cast: landlord Ngozi (08030000004, Zenith account locked), caretaker Musa (08030000002, Access account locked), tenant Amina (08030000001). Only the two bank transfers are signed webhook calls.

| Step | Result |
|---|---|
| 0a Landlord: Settings, Your letting agent, Caretaker, types the caretaker's phone, Invite my caretaker | **Worked.** "Invite sent. Your caretaker accepts it in their app." |
| 0 Caretaker opens Settings, Your letting agent, taps Accept | **Worked** (see N6 for the wording). |
| 1 Caretaker drafts via New letting (rent, landlord phone, city, street, tenant phone, picks date by typing 14/10/2028) | **Worked**, but with the agent screen and a 10% fee (N2). Result strip "Draft ready ... total hold ₦1,320,000". The first attempt with Musa as landlord was refused at the lock (DOUBLE_LETTING, deviation 6). |
| 2 Landlord opens Lock, taps Lock account & approve | **Worked** (deal exists; my script's state read-back failed, not the tap). |
| 3a Tenant opens the deed, taps Continue to bank transfer | **Worked.** |
| 3b 40% arrives, tenant reopens | **Worked.** STILL TO SEND. |
| 3c Tenant taps I have sent | **Worked.** |
| 3d Rest arrives | **Worked.** Deal funded. |
| 4 Landlord opens Keys Ready, taps Mark keys ready | **Worked.** "Keys marked ready ... The ₦1,320,000 stays in the hold until the tenant tests the keys." Flat reads "A flat, Kaduna". |
| 5 Caretaker opens the keypad, taps The keys are at the flat | **Worked.** Keypad "Ask the tenant for a code". |
| 6-pre Tenant opens Test the keys with the codes request blocked | **Worked** (verified table row 6). |
| 6a Tenant opens Test the keys | **Worked.** Window card "Pick up by Thu 19 Oct 2028, 12:00 am (Lagos time) · 690 days 17 h left"; both codes shown. |
| 6b Tenant taps Extend by 48 hours once | **Worked.** |
| 7 Caretaker taps Release code and keys the four digits | **Worked.** "Released · Both paid ₦1,200,000 to Landlord · ₦120,000 to You". Deal `completed_released`. |

Nothing broke by tap. What broke is the meaning (N2) and the invite wording.

## Looks right but would fail in real life

1. **A caretaker earns the agent fee** (N2). A landlord who believes the ₦0 caretaker promise on the sheet can still have the caretaker draft at 10%.
2. **The tenant cannot see who listed the flat** (N1), and a free-listing agent is shown as a "caretaker" by the server rule.
3. **Pickup window of 690 days** (by design: five days after the tenancy start, which here is 2028). The landlord's rent stays held for that time if the keys are not collected, and "Time left 690 days" next to a button "Extend by 48 hours" reads oddly. Not new since round 5; the sentence is now honest, the length is the product question.
4. **Musa's meter is full** until 2030: a real landlord with a fixed meter and letting dates beyond the 2-year picker limit could not draft any new letting, and the lock is refused without saying which letting blocks it. Not tested for the message text beyond "this property already holds an active letting for an overlapping tenancy."
5. **Two drafts for the same flat:** both lock; the second tenant is told only at checkout. Still true (fix 6 deviation 2), and the tenant of the loser sees a calm "Money coming back" screen only if money was already sent.
6. **Refund screen** says money is coming back but the countdown still ticks and "confirms in ~15 seconds" is still shown (N3).
7. **Active count and held total** include finished and refunded lettings (N4), so a tenant's "₦46,970,000 protected" is not true.
8. **The sandbox name check passes only for one fixture name**; a real landlord's real name will match or fail by the live bank's rule. Nothing proves a real NUBAN match.
9. **Date entry is now day-first**, but the mock-style calendar still opens on a month grid; a Kaduna user typing `04/05/2027` gets 4 May 2027, correct.

## Not checked

The Matched state on 04, the keyboard cases, a real device, 360 px, dark mode, the "Lock bank" row on the agent's list (cause not traced), whether the 110 px band under the Explore dock is intended, an `underpaid` money card, role words on a listing whose landlord has no meter proof (the server sends no role then). Risk: N2 is a money-moment promise that the sheet makes and the flow does not keep.
