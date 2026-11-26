# MaiGida build state (Kiro owns this file)

Board: `hermes kanban --board mai-gida list`. Profile `farmhand`; model per card (DeepSeek-V4.1-Flash or FW-GLM-5.3-Flash on `custom:azure-foundry`).

## Done on `build`
- M0.1 to M0.5 ticked. Row 18 package commit `8562a88`, briefs commit `b5c051c`. Package suite 1,048 green.

## Batch 1 (lanes created, cards dispatched 26 Nov)
| card | task | lane | model | parents |
|---|---|---|---|---|
| t_f59a4bbf | M1.1 | m1a | DeepSeek | none (running) |
| t_4dad3f18 | M1.2 | m1a | DeepSeek | M1.1 |
| t_401497de | M1.3 | m1b | GLM | M1.1 |
| t_565f78ea | M1.4 | m1b | GLM | M1.3, M1.2 |

Batch 1 is mostly serial at the start because M1.3 needs the M1.1 migrations; m1a and m1b overlap after M1.1.

## Next
1. Review checkpoint when M1.4 completes: diff `mg/m1a` and `mg/m1b` against `_common.md`, run the arch test, Pest, `post-task-verify.php`, merge both into `build`, tick M1.1 to M1.4.
2. Batch 2: `_lane-setup.sh m2a`, `_lane-setup.sh m2b` (off the merged `build`), create cards, review, merge, tick M1.5, M2.1, M2.3.
3. Kiro direct: M2.2 and M2.4.
4. Batch 3 (m3a, m3b, m3c), Batch 4 (m4). Stop after M4.2. No M4.3 deploy and no push without owner go-ahead.
