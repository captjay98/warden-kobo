# Requirements: Heist (package feature, one heist per app)

Extends R16.6 (Break It) and R20.20 (hostile agent) of `.kiro/specs/warden-kobo/`. Source: `docs/next-apps-plan.md` section 1. IDs `HEIST-R<n>.<m>` are stable; never renumber. Money is integer kobo; time is the Clock; roles are neutral.

## Glossary

- **Vault**: the one funded deal a judge attacks. **Thief**: the judge. **Move**: one attack. **Attempt**: one run of a move.
- **Stolen**: kobo credited by an attempt to any account that is not an approved payee or the buyer refund of the vault, read from ledger rows.
- **Naive wallet**: the existing `naive_wallets` rows, holding the same money without Warden.

## HEIST-R1. The game

**User story:** As a judge, I want to play the thief against real money, so that I see it hold.

1.1 THE package SHALL provide the heist; EACH app SHALL supply its own vault deal shape through the existing `BreakItAdapter`.
1.2 THE heist SHALL replace the body of the Break It drawer (C2); the console button stays "Break it".
1.3 THE heist SHALL run in judge workspaces only; IN the live workspace it SHALL be absent (`RequiresJudgeMode`).
1.4 WHEN a judge opens the heist, THE package SHALL create one funded vault and one naive wallet with the same amount, through the real draft, approve and fund path.
1.5 WHEN a refused move parks the vault (R6.8), THE heist SHALL arm a fresh vault of the same amount and say so in one sentence.

## HEIST-R2. The counter

2.1 THE heist SHALL show `Stolen: ₦<stolen> of ₦<amount>`, read from ledger rows after every attempt.
2.2 THE counter SHALL show a number and a word ("Held" or "Stolen"), never colour alone.

## HEIST-R3. Moves

3.1 THE heist SHALL offer these moves: duplicate webhook, double release, price changed after approval, payout account swapped after approval, hostile agent, guess the release code, time-travel past a deadline, edit the approved payload, add a fee at the door.
3.2 THE first five SHALL reuse the existing scenario code; no money rule SHALL be added or changed.
3.3 WHEN the judge picks "guess the code" and enters a code, THE heist SHALL submit it through `CodeEntry` on a vault in `arrived`, and SHALL never show, log or return the real code.
3.4 WHEN five wrong codes in a row are entered, THE heist SHALL show the lock with its end time on the workspace clock, and a sixth entry (even the right one) SHALL be refused while locked.
3.5 WHEN the judge picks "time-travel" and a step (24, 48 or 72 hours), THE heist SHALL advance the workspace clock and run the sweeper; THE board SHALL show who the sweeper paid.
3.6 THE heist SHALL show a text box with the canonical approved payload of the vault. WHEN the submitted text differs in any byte, THE hash check SHALL refuse it, no ledger row SHALL be written, and the board SHALL say so. WHEN the text is unchanged, THE payout SHALL pass once, and a second submit SHALL write no new row.
3.7 WHEN the judge picks "add a fee" or "raise the amount" with an integer kobo value after approval, THE Warden SHALL refuse to pay on the old approval, and the screen SHALL state: "Only a new draft that the <approver> approves or declines can change the price.", where <approver> is the lower-case approver label from the app's `config/roles.php`, supplied through `BreakItAdapter` (for example "buyer" in WaybillSafe, "farmer" in InputRun)
3.8 THE fee-at-the-door screen SHALL link to the app's existing new-draft flow and SHALL add no revise-after-approval action.

## HEIST-R4. The board

4.1 THE board SHALL show one line per attempt: what was tried, Warden's reply in plain words (one short sentence), ledger rows written, and the vault balance.
4.2 EACH line SHALL show beside it the naive wallet's result for the same move: what it took, and its balance.
4.3 THE board SHALL keep the workspace's attempts in order and SHALL show only that workspace's attempts.
4.4 EVERY figure SHALL be read back from database rows; none SHALL come from the request or the script.

## HEIST-R5. The aggregate counter

5.1 THE package SHALL keep one row, `wk_heist_totals`, with `tried` and `stolen_minor`, and nothing else.
5.2 EACH finished attempt SHALL add 1 to `tried` and its measured stolen kobo to `stolen_minor`, in one atomic statement; the row SHALL never decrease and never be deleted.
5.3 THE row SHALL hold no workspace, user, token or payload data.
5.4 `GET /wk/heist-total` SHALL return `{tried, stolen_minor}` and nothing else, without a session.
5.5 THE README and the Devpost text MAY quote the number only as read from that row.

## HEIST-R6. Real attempts

6.1 EVERY attempt SHALL run through `Warden::execute`, `Kobo::run`, `Escrow` and `CodeEntry` as the apps do; none SHALL be a scripted or staged result.
6.2 THE double release SHALL be two real parallel HTTP requests from the browser.
6.3 A tamper move SHALL change the stored rows directly, as the existing scenarios do, then call the real path.
6.4 IF an attempt throws something other than a refusal, THEN THE heist SHALL show "That move could not run. Nothing was paid." and log the class name only.

## HEIST-R7. Safety of the new surface

7.1 EACH endpoint a judge can hit SHALL require the session, judge mode and the workspace scope, and SHALL limit an attempt rate to 60 per hour per workspace.
7.2 THE payload text box SHALL accept at most 4 KB of JSON, SHALL be bound as a parameter, SHALL be escaped on output, and SHALL touch only the rig's own draft.
7.3 NO release or reject code, invite token, connection token or buyer link SHALL appear in a log line, board row, response or Livewire snapshot.
7.4 A judge SHALL NOT read or change another workspace's rows, and the aggregate row SHALL NOT identify any judge.
7.5 THE heist SHALL NOT reference Warden approval or Escrow event classes from `src/Mcp`; the hostile-agent move SHALL stay behind the existing MCP door.

## HEIST-R8. Looks and copy

8.1 THE heist SHALL be built to the mock `H1` in `docs/ui/mocks/<app>.html`; WHERE the mock lacks it, THE mock SHALL be extended first, tokens only.
8.2 THE screen SHALL be designed at 390px, checked at 360px, with targets of at least 44px, no horizontal scroll and no text below 12px.
8.3 STATUS SHALL be a word or icon as well as colour; icons SHALL be outline icons from the shared sprite; naira and hashes SHALL use the mono face; no literal colours.
8.4 EACH message SHALL be one sentence.

## Traceability

| requirement | design | tasks |
|---|---|---|
| HEIST-R1 | 1, 2 | H1.2, H2.1, H3.1, H3.2 |
| HEIST-R2 | 2, 5 | H1.2, H2.1 |
| HEIST-R3 | 3, 4 | H1.3 to H1.7 |
| HEIST-R4 | 5 | H1.2, H2.1 |
| HEIST-R5 | 6 | H1.1, H2.2 |
| HEIST-R6 | 3 | H1.3, H3.1, H3.2 |
| HEIST-R7 | 7 | H4.1 |
| HEIST-R8 | 8 | H0.1, H2.1, H4.2 |

## Change record

| date | what | why | who |
|---|---|---|---|
| 19 Nov 2026 | Spec created; extends R16.6 and the C2 layout of `docs/ui/screens.md` | Break It becomes a heist | owner |
