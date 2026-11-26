# Lane m3a (GLM): web surfaces

Read `docs/mai-gida/briefs/_common.md` first, then:
- requirements.md: MG-R12, MG-R13; design.md: §11; tasks.md: M3.1
- UI: `docs/ui/mocks/mai-gida.html`, `docs/ui/screens.md`, the ui steering rules (tokens only, self-hosted fonts, 390px first, 360px checked, 44px targets).

Worktree `.worktrees/m3a`, branch `mg/m3a`. Dev DB `wk_lane_m3a`, test DB `wk_lane_m3a_test`.

## Task
- M3.1 `/` (EdgeCache Tubali landing with live `/wk/heist-total` and real Flutter screenshots), `/about` (verified laws and CBN honesty), `/l/{token}` (shareable guest preview), `/console` (Judge Console, 9-move Heist, Connect Your Own AI). Red first: `tests/Feature/WebSurfacesTest.php`.

## Notes
- The landing has no session and no CSRF, is the same bytes for everyone, and never touches the database. No `WaybillSafe` or `InputRun` words or links.

## Verify before `complete`
- `WebSurfacesTest` passes; `cd mai-gida && DB_DATABASE=wk_lane_m3a_test composer test` is green.
