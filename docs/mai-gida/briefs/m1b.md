# Lane m1b (GLM): listings, importer, letting flow, NIP checkout

Read `docs/mai-gida/briefs/_common.md` first, then these exact sections of `.kiro/specs/mai-gida/`:
- requirements.md: MG-R3, MG-R5, MG-R6, MG-R9, MG-R13
- design.md: §3A, §4 (letting flow), §5, §6
- tasks.md: M1.3, M1.4

Worktree `.worktrees/m1b`, branch `mg/m1b`. Dev DB `wk_lane_m1b`, test DB `wk_lane_m1b_test`.

## Tasks (in order, one commit each)
- M1.3 Verified Flats + External Listing Bridge (`ListingFeedInterface`, `ListingImportService`, honest all-in Year-1 calculation, auto-unlist on hold). Red first: `tests/Feature/ListingExploreTest.php` with the six names in tasks.md.
- M1.4 `LandlordApprovalCondition`, `StateRulePackCondition`, letting flow through `PartyGate`, `VirtualAccountInterface` (Paystack DVA Sandbox + Live HTTP + idempotent `charge.success` webhook). Red first: `tests/Feature/LettingHoldAndCheckoutTest.php` with the four names in tasks.md.

## Notes
- M1.3 needs the `listings` migration from lane m1a's M1.1. The M1.3 card is a child of m1a's M1.1 card. When it starts, run `git merge mg/m1a` once in your worktree and `php artisan migrate`. Never write your own copy of any table. If m1a later changes a table you use, merge again.
- Act on deals only through `PartyGate` and `DraftGateway`; never `Escrow::apply`, `Warden::approve` or `Warden::cancelDraft`.
- A tamper after approval (rent or NUBAN) throws `WardenTamperException` with 0 ledger rows. A duplicate NIP webhook credits the hold once (`provider_event_id` unique).
- The all-in Year-1 total is integer kobo through `Money`; user screens show Naira only.

## Verify before `complete`
- The named tests pass with the exact names from tasks.md.
- `cd mai-gida && DB_DATABASE=wk_lane_m1b_test composer test` is green, `SkeletonBoundaryArchTest` included.
