# Lane m2a (DeepSeek): handover, Row 18 reject, dispute, receipt, renewal

Read `docs/mai-gida/briefs/_common.md` first, then these exact sections of `.kiro/specs/mai-gida/`:
- requirements.md: MG-R7, MG-R9
- design.md: §2, §4, §9
- tasks.md: M1.5

Worktree `.worktrees/m2a`, branch `mg/m2a` (off `build` after Batch 1 merged). Dev DB `wk_lane_m2a`, test DB `wk_lane_m2a_test`.

## Tasks
- M1.5 Handover single-use codes, Row 18 reject, dispute + `DisputeSummarizerInterface` + resolver split, `DeedExplainerInterface` (en/ha/pcm highlights), stamped PDF receipt, Year-2 direct renewal reminder. Red first: `tests/Feature/HandoverAndDisputeTest.php` with the four names in tasks.md.

## Notes
- Release and Reject codes are single-use, stored hashed, and never appear in logs, audit rows, MCP output or Livewire state. Use the package `CodeEntry` and the `PartyGate` code wrappers.
- The Reject Code applies Row 18 (`reject_no_return`): 100% back to the tenant, 0 to the agent, the listing returns to `available`.
- AI helpers (summarizer, deed explainer) are optional, behind interfaces with deterministic fallbacks, and never touch money, parties or approval.
- The dispute summary is neutral (no fault finding). A person (resolver) decides; an exact-sum split clears the hold to 0.

## Verify before `complete`
- `HandoverAndDisputeTest` passes with the exact names from tasks.md.
- `cd mai-gida && DB_DATABASE=wk_lane_m2a_test composer test` is green, `SkeletonBoundaryArchTest` included.
