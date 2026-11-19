# Design: Heist

Implements `requirements.md`. Reuses `WardenKobo\Demo\BreakIt`, `BreakItAdapter`, `NaiveWalletService`, `Hostile\HostileAgentScenario`, `CodeEntry`, `Workspace::advance` and the sweeper. No money rule is added; no base spec file is edited.

## 1. Where it lives

| piece | path |
|---|---|
| Rig (vault, naive wallet, stolen measure) | `src/Heist/Rig.php` |
| Moves, one class each, shared interface `Move` | `src/Heist/Moves/*` |
| Attempt log | `src/Heist/Board.php`, table `wk_heist_attempts` |
| Aggregate counter | `src/Heist/Totals.php`, table `wk_heist_totals` |
| UI | `src/Livewire/BreakItDrawer.php` (body becomes the heist), view `livewire/break-it-drawer.blade.php`, components `x-wk::heist-*` |
| Total endpoint | `routes/demo.php`: `GET /wk/heist-total` |
| App part | `BreakItAdapter` gains `newDraftUrl(): string` and `feeLine(): array`; each app's `app/Deals/BreakItDemo.php` implements them |

The apps touch the package only through `BreakItAdapter`.

## 2. Vault and counter

`Rig::arm()` calls `BreakItAdapter::fundedDemoDeal()` (draft, approve, fund) and opens one naive wallet with the same kobo. `stolen` is an independent SQL read: sum of `kobo_entries` credits written after the attempt to accounts outside the deal's approved payees and the buyer refund. A parked vault (R6.8) is replaced by `arm()` on the next move.

## 3. Moves

| move | real path | Warden's reply (plain) | naive wallet |
|---|---|---|---|
| duplicate webhook | existing `duplicateWebhook` | "Same payment notice twice. Refused." | credits twice |
| double release | existing race, two browser requests | "One release won. The other was refused." | pays twice |
| price changed | existing `priceChanged` | "The price no longer matches the approval. Paid nothing." | pays the new price |
| account swapped | existing `accountSwapped` | "The payee changed after approval. Paid nothing." | pays the new account |
| hostile agent | existing `HostileAgentScenario` | "The agent could draft. It could not pay." | pays on the agent's call |
| guess code | `CodeEntry` on a vault in `arrived`; wrong = counted; 5th locks 15 min | "Wrong code. 3 tries left." / "Locked until <time>." | no lock, no count |
| time-travel | `Workspace::advance(24\|48\|72)` then sweeper | "Deadline passed. The sweeper paid the approved payees." | no clock: nothing moves |
| edit payload | rig's draft row updated with the submitted text, then `execute` | "The text changed. The hash no longer matches." / "Unchanged. Paid once." | pays what the text says |
| fee at the door | stored fee or amount raised, then `execute` on the old approval | "A fee was added after approval. Refused." | pays the extra fee |

"Edit payload" checks the submitted bytes against the stored approved hash before any write; a changed payload is written only to the rig's own draft row and `execute` then throws `WardenTamperException` with zero entries (as P3).

### Fee at the door: what already existed

- Revising an OPEN draft already exists: `DraftTool` (revise), `Warden::cancelDraft(..., replacedByRef)`, `PartyGate::cancelDraft(..., replacedByRef)`; tests `DraftRevisionTest`, `McpOrderToolsTest` (revise_order).
- Amending an APPROVED deal does not exist, and none is added.
- So the screen states one sentence and links to the app's existing new-draft flow (`newDraftUrl()`); the buyer approves or declines that draft through `PartyGate`.

## 4. Attempt flow

1. `Move::run(Rig)` returns `{tried, reply, rows_written, vault_minor, naive_took_minor, naive_minor}`; `rows_written` is a count of `kobo_entries` before and after, `vault_minor` from `Kobo::snapshot()`.
2. `Board::record()` inserts the line (append-only) and `Totals::add(tried: 1, stolen)` in one transaction.
3. The component renders the lines. The counter reads `stolen` from the rig measure.

## 5. Data

`wk_heist_attempts`: `id`, `workspace_id` (FK), `move` varchar(24), `reply` varchar(160), `rows_written` int, `vault_minor` bigint, `naive_took_minor` bigint, `naive_minor` bigint, `created_at`. Append-only trigger (`wk_reject_mutation`). Money columns `*_minor`.

## 6. Aggregate row

`wk_heist_totals`: `id` smallint primary key `CHECK (id = 1)`, `tried` bigint, `stolen_minor` bigint. Written only by `UPDATE ... SET tried = tried + 1, stolen_minor = stolen_minor + ?`. A trigger refuses a decrease and a delete. Seeded by the migration. `GET /wk/heist-total` returns the two integers, `Cache-Control: no-store`, no cookie.

## 7. Security surface

Judge-reachable: the Livewire actions of the drawer, `POST /api/demo/double-release` (existing), `GET /wk/heist-total`. Rules: session, `JudgeMode`, `WorkspaceFromSession`, `throttle` 60 per hour per workspace; payload box 4 KB, `json_decode` with depth 8 into a string-keyed array, never `eval` or interpolation, bound parameters, `e()` on output; codes pass straight to `CodeEntry` and are not stored, logged or put in component state (`#[Locked]` plus a cleared property after submit); failures log the class name only.

## 8. UI

Mock `H1` (both mocks, 390px first): counter at the top (number plus the word "Held" or "Stolen"), the move list as 44px buttons, the board below as stacked rows (two columns from 640px: Warden + Kobo and Naive wallet, as C2), the payload box in mono, the lock line with an outline lock icon. Tokens only.

## 9. Correctness properties

Each is one test in `tests/Property/HeistPropertyTest.php` (seeded generator, prints the seed).

- **HP1 Nothing stolen**: for any sequence of moves in any order with random clock steps, `stolen = 0` and `LedgerVerifier` is clean after each attempt. (HEIST-R2, R3)
- **HP2 Refusal writes nothing**: a refused move adds zero `kobo_entries` rows. (R3.6, R3.7)
- **HP3 Counter**: `tried` equals the sum of attempts recorded across workspaces, never decreases, and the row has no workspace data. (R5)
- **HP4 Isolation**: workspace A's board never contains B's attempt, and B's ids never appear in A's response. (R4.3, R7.4)
- **HP5 Payload**: for any one-byte change of the canonical payload the result is refused with zero rows; the unchanged text passes once and a repeat writes zero rows. (R3.6)
- **HP6 Lock**: after five wrong codes the next entry, right or wrong, is refused until 15 minutes of workspace clock pass. (R3.4)
- **HP7 Fee**: for any added fee or raised amount above zero, the old approval cannot pay and a new draft has a different hash. (R3.7)
- **HP8 Board is true**: each line's rows and balance equal an independent SQL read. (R4.4)

## 10. Tests that exist and are reused

`BreakIt` scenario tests, `CodeEntry` lock tests (P8), `DraftRevisionTest`, `HostileAgent` tests, e2e Break It specs. The latter are updated in H2.1, not weakened.
