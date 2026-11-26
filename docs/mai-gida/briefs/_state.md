# MaiGida build state (Kiro owns this file)

Board: `hermes kanban --board mai-gida list`. Profile `farmhand`; model per card (DeepSeek-V4.1-Flash or FW-GLM-5.3-Flash on `custom:azure-foundry`).

## Done on `build`
- M0.1 to M0.5 and M1.1 to M1.4 ticked and merged (`mg/m1a` and `mg/m1b`).
- Batch 1 run times: M1.1 797s and M1.2 590s (DeepSeek), M1.3 788s and M1.4 965s (GLM). All four exit 0, one run each.
- Review fixes by Kiro on `build`: unowned external listings (no fake user, `owner_user_id` nullable, letting refuses `listing_unowned`), `QuoteCheckService` uses `Clocks`. `mai-gida` suite 30 green.
- Defect tally for model choice: DeepSeek 0 rule violations (renamed columns, documented, and a broken `DatabaseSeeder`); GLM 2 on M1.3 (users insert, `now()`), 0 found on M1.4.

## Batch 2 (next): lanes m2a (M1.5, DeepSeek) and m2b (M2.1 then M2.3, GLM). See the board for card ids.

## After Batch 2
1. Review, merge, tick M1.5, M2.1, M2.3.
2. Kiro direct: M2.2 (MCP) and M2.4 (BreakItDemo, MGP1 to MGP10).
3. Batch 3 (m3a GLM, m3b and m3c DeepSeek), Batch 4 (m4 GLM). Stop after M4.2. No M4.3 deploy and no push without owner go-ahead.

## Batch 2 cards (dispatched 26 Nov)
| card | task | lane | model | parents |
|---|---|---|---|---|
| t_436029b0 | M1.5 | m2a | DeepSeek | none |
| t_a2be1fdd | M2.1 | m2b | GLM | none |
| t_2af8c10c | M2.3 | m2b | GLM | M1.5, M2.1 |

Lanes m2a and m2b branched from `a090223`; `build` has since gained `11e0f15` (storage dirs tracked). Both lane worktrees already have those dirs untracked, so at merge time delete `mai-gida/storage/framework/*/.gitignore` and `mai-gida/storage/logs/.gitignore` in the lane (or the merge will refuse), then merge.
Leftover databases `wk_lane_review` and `wk_lane_review_test` need the owner to drop them (the shell guard blocks `dropdb`).
