# MaiGida build state (Kiro owns this file)

Board: `hermes kanban --board mai-gida list`. Profile `farmhand`; model per card (DeepSeek-V4.1-Flash or FW-GLM-5.3-Flash on `custom:azure-foundry`).

## Done on `build`
- M0.1 to M0.5 and M1.1 to M1.4 ticked and merged (`mg/m1a` and `mg/m1b`).
- Batch 1 run times: M1.1 797s and M1.2 590s (DeepSeek), M1.3 788s and M1.4 965s (GLM). All four exit 0, one run each.
- Review fixes by Kiro on `build`: unowned external listings (no fake user, `owner_user_id` nullable, letting refuses `listing_unowned`), `QuoteCheckService` uses `Clocks`. `mai-gida` suite 30 green.
- Defect tally for model choice: DeepSeek 0 rule violations (renamed columns, documented, and a broken `DatabaseSeeder`); GLM 2 on M1.3 (users insert, `now()`), 0 found on M1.4.

## Done on `build` (26 Nov)
- M0.1-M0.5, M1.1-M1.5, M2.1-M2.4 ticked and merged. mai-gida 63 Pest green, package 1,050 green.
- Kiro-fixed at review: Row 18 reject code through the package, unowned external listings, Clocks, double-letting fingerprint linked at lock and asserted at funding.

## Batch 3 cards (dispatched 26 Nov; three lanes run at once)
| card | task | lane | model | parents |
|---|---|---|---|---|
| t_db095a8a | M3.1 | m3a | GLM | none |
| t_e62c27af | M3.2 | m3b | DeepSeek | none |
| t_c3364173 | M3.3 | m3b | DeepSeek | M3.2 |
| t_46e25040 | M3.4 | m3c | DeepSeek | none |
| t_26e2f9c4 | M3.5 | m3c | DeepSeek | M3.4 |
| t_4dae443c | M3.6 | m3c | DeepSeek | M3.5, M3.3 |

M3.6 needs all 23 screens: when M3.3 is done, merge `mg/m3b` into `mg/m3c` (expect router conflicts) BEFORE M3.6 starts, or it will block by design.

## After Batch 3
1. Review once at the end of the slice (Option D): arch test, Pest, `flutter analyze && flutter test`, `post-task-verify.php`; merge m3a, m3b, m3c; tick M3.1-M3.6.
2. Batch 4 lane m4 (GLM): M4.1 security audit, M4.2 Playwright matrix. Stop after M4.2. No M4.3 deploy and no push without owner go-ahead.
3. Owner: drop leftover DBs `wk_lane_review`, `wk_lane_review_test`.
