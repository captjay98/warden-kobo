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
