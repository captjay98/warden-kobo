# Lane m1a (DeepSeek): migrations, rule packs, property verification

Read `docs/mai-gida/briefs/_common.md` first, then these exact sections of `.kiro/specs/mai-gida/`:
- requirements.md: MG-R2, MG-R4, MG-R5, MG-R9, MG-R13
- design.md: §3 (every table in §3B is yours), §4, §6
- tasks.md: M1.1, M1.2

Worktree `.worktrees/m1a`, branch `mg/m1a`. Dev DB `wk_lane_m1a`, test DB `wk_lane_m1a_test`.

## Tasks (in order, one commit each)
- M1.1 Migrations + seeded State Rule Packs `KD`, `FC`, `LA`, `NG_DEFAULT`. Red first: `tests/Feature/StateRulePackTest.php` with the three test names in tasks.md.
- M1.2 3-path property verification (`MeterVerifierInterface` VTpass/Sandbox, bill upload with `BillExtractorInterface`, live camera video with GPS), `BankIdentityInterface` (NUBAN + NIN), `PropertyDoubleLettingCondition`. Red first: `tests/Feature/PropertyVerificationTest.php` with the four names in tasks.md.

## Notes
- You own EVERY migration in design §3B (`listings`, `lettings`, `landlord_approvals`, `virtual_accounts`, `quote_checks`, `renewal_reminders`, ...) so no other lane adds an overlapping migration. Lane m1b waits for your M1.1 commit.
- Rule packs: Kaduna and FCT are `platform_rule`, never `law`; FCT 12-month cap `proposed_off` by default; Lagos 10% single-agent, 10% legal, refuses the inspection fee, carries the 2011 prime-area footnote.
- Every adapter has a deterministic Sandbox implementation (the default) and a Live HTTP one behind an interface in `app/Contracts/`.
- Append-only triggers on the tables the design marks append-only; `*_minor` bigInteger only.

## Verify before `complete`
- The named tests pass with the exact names from tasks.md.
- `cd mai-gida && DB_DATABASE=wk_lane_m1a_test composer test` is green, `SkeletonBoundaryArchTest` included.
