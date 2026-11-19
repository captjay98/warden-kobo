# Implementation Plan: Heist

Implements `requirements.md` (HEIST-R1 to R8) per `design.md` (sections cited as §n; properties HP1 to HP8). Every behaviour task is red first on PostgreSQL: write the named test, watch it fail, then implement. Tests live in `packages/warden-kobo/tests/` unless a task says an app.

## Tasks

## H0. Mock first

- [x] H0.1 Add screen `H1` (counter, move list, board, payload box, lock line, fee-at-the-door path sentence) to `docs/ui/mocks/waybill-safe.html` and `docs/ui/mocks/input-run.html`, tokens only, and a C2 note plus `H1` entry in `docs/ui/screens.md`. Red first: `tests/Arch/HeistMockTest.php` ("both mocks hold an H1 block with no literal colour, no font size below 12px and no target under 44px"). Screenshots at 390 and 360 saved to `docs/ui/shots/<app>/H1-mock-{390,360}.png`. (HEIST-R8.1 to R8.3, §8)

## H1. Package engine

- [x] H1.1 Counter: migration for `wk_heist_totals` (one row, `CHECK id = 1`, decrease and delete refused by trigger) and `Totals::add`. Red first: `tests/Feature/HeistTotalsTest.php` ("one row only", "add is atomic under 8 parallel processes", "a decrease or delete is refused", "the row holds no workspace column"). (HEIST-R5.1 to R5.3, §6)
- [x] H1.2 Rig, board and stolen measure: migration `wk_heist_attempts` (append-only), `Rig::arm`, `Board::record`, independent SQL `stolen`, `BreakItAdapter::newDraftUrl` and `feeLine`. Red first: `tests/Feature/HeistRigTest.php` ("arm funds one vault and one naive wallet of the same kobo", "a parked vault is re-armed", "a line records rows and balance read from the tables", "the board shows only this workspace"). (HEIST-R1.4, R1.5, R2.1, R4.1 to R4.4, §2, §4, §5)
- [x] H1.3 The five existing moves as `Move` classes with board lines and naive results. Red first: `tests/Feature/HeistExistingMovesTest.php` ("each of the five records a line, stolen 0 and the naive took more than 0", "no money class changed" by arch check). (HEIST-R3.1, R3.2, R6.1 to R6.3, §3)
- [x] H1.4 Guess the code: vault in `arrived`, entry through `CodeEntry`, lock line with end time, no code in output. Red first: `tests/Feature/HeistGuessCodeTest.php` ("five wrong codes lock", "the right code is refused while locked", "the lock ends 15 minutes on the workspace clock", "no code appears in the response, log or snapshot"). (HEIST-R3.3, R3.4, R7.3, §3)
- [x] H1.5 Time-travel: advance 24, 48 or 72 hours, run the sweeper, board says who was paid. Red first: `tests/Feature/HeistTimeTravelTest.php` ("a step other than 24, 48 or 72 is refused", "the sweeper pays the approved payees only", "the live workspace clock is not touched"). (HEIST-R3.5, §3)
- [x] H1.6 Edit the approved payload: canonical text box, hash check, one pass. Red first: `tests/Feature/HeistPayloadTest.php` ("a one-byte change is refused with zero rows", "the unchanged text pays once and a repeat writes nothing", "text over 4 KB or deeper than 8 levels is refused", "markup in the text is escaped on output"). (HEIST-R3.6, R7.2, §3)
- [x] H1.7 Add a fee at the door: raise the fee or amount after approval, refuse, state the path, link to the new-draft flow. Red first: `tests/Feature/HeistFeeAtDoorTest.php` ("an added fee on the old approval writes zero rows", "the reply is the one path sentence", "no revise-after-approval route exists", "a new draft has a different hash"). (HEIST-R3.7, R3.8, §3)
- [x] H1.8 Properties HP1 to HP8 with the seeded generator. Red first: `tests/Property/HeistPropertyTest.php` ("HP1 nothing stolen" through "HP8 board is true"). (HEIST-R2 to R5, §9) Note (19 Nov 2026 review): red first was not shown for this task; the failing run was not recorded.

## H2. Screen and endpoint

- [x] H2.1 Rebuild the Break It drawer body as the heist, to mock `H1`, rate limit 60 per hour per workspace; update the existing drawer tests and e2e, none weakened. Red first: `tests/Feature/HeistDrawerTest.php` ("the counter reads Stolen: ₦0 of the vault amount", "judge mode only", "the 61st attempt in an hour is refused", "no heist in the live workspace") and `tests/e2e/heist.spec.ts` ("the double release overlaps and one wins"). (HEIST-R1.2, R1.3, R2, R4, R7.1, R8, §8)
- [x] H2.2 `GET /wk/heist-total`: two integers, no session, `no-store`. Red first: `tests/Feature/HeistTotalEndpointTest.php` ("returns tried and stolen_minor only", "sets no cookie", "an unknown key is not echoed"). (HEIST-R5.4, R5.5, §6)

## H3. The two apps

- [x] H3.1 WaybillSafe heist: `BreakItDemo` gains `newDraftUrl` and `feeLine`; the vault is the ₦155,000 deal. Red first: `waybill-safe/tests/Feature/HeistTest.php` ("all nine moves record a line", "Stolen: ₦0 of ₦155,000", "the fee link opens the new-deal screen") and `waybill-safe/tests/e2e/heist.spec.ts`. (HEIST-R1.1, R6, §1)
- [x] H3.2 InputRun heist: same for the 10-bag order of ₦187,000, labelled "Sample Feed Mill Catalog". Red first: `input-run/tests/Feature/HeistTest.php` ("all nine moves record a line", "Stolen: ₦0 of ₦187,000", "the fee link opens the new-order screen", "the catalog label shows") and `input-run/tests/e2e/heist.spec.ts`. (HEIST-R1.1, R6, §1) Note (19 Nov 2026 review): red first was not shown for this task; the failing run was not recorded.

## H4. Audit and gates

- [x] H4.1 Security audit of the new surface: list every endpoint and action a judge can hit, the counter row and the payload box; check injection, cross-workspace leak, rate limit, and codes or tokens in logs. Red first: `tests/Feature/HeistSecurityTest.php` ("a judge cannot read another workspace's attempts", "the counter exposes no workspace data", "a hostile payload (SQL, script, nested 9 levels, 5 KB) is refused or escaped", "a canary code never appears in a log, response or snapshot", "an unauthenticated or live-mode request is refused") and a written result in `docs/notes/heist-security.md`. (HEIST-R7, §7)
- [x] H4.2 Browser QA matrix on both apps at 1440, 1024, 390 and 360px (InputRun also dark) with the `browser-qa-matrix` skill: targets 44px, no horizontal scroll, no text under 12px, status not by colour alone, no literal colours; evidence under `docs/ui/shots/<app>/H1-*.png`. (HEIST-R8, §8)
- [x] H4.3 Full verification: `composer test` in the package and both apps, Playwright heist specs, `php .kiro/hooks/tests/run.php`, then a devlog `[live]` entry. (HEIST-R1 to R8)

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["H0.1", "H1.1"] },
    { "id": 1, "tasks": ["H1.2"] },
    { "id": 2, "tasks": ["H1.3", "H1.4", "H1.5", "H1.6", "H1.7"] },
    { "id": 3, "tasks": ["H1.8", "H2.1", "H2.2"] },
    { "id": 4, "tasks": ["H3.1", "H3.2"] },
    { "id": 5, "tasks": ["H4.1", "H4.2"] },
    { "id": 6, "tasks": ["H4.3"] }
  ]
}
```

## Notes

- Amounts in tests are kobo; the vaults are WaybillSafe 15,500,000 and InputRun 18,700,000.
- Time comes from the Clock only. No hook, steering or base spec file is edited by these tasks.
- Cut within a group, in this order, if time is short: the dark-mode check of H4.2, then HP8, never H4.1.
