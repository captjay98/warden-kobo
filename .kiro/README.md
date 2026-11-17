# .kiro: how Warden + Kobo uses Kiro

Every Kiro feature used here, the file that holds it, the rule it enforces and where to see it work.
Check everything with `php .kiro/hooks/tests/run.php` (hooks) and `php .kiro/hooks/tests/ready.php` (whole `.kiro`).

| Kiro feature | File | What it enforces | Evidence |
|---|---|---|---|
| Spec | `specs/warden-kobo/` | Requirements, design and a task list the build follows red first | `tasks.md` ticks; `docs/spec-issues.md` |
| Steering (always) | `steering/{product,tech,structure,boundary}.md` | Kobo/Warden/Escrow, pinned stack, layout, skeleton boundary | read on every session |
| Steering (fileMatch) | `steering/{money,roles,ui}.md` | Integer kobo and neutral roles for code, migration, lang and view files; UI tokens for views, CSS and e2e | loads when a matching file is touched |
| Steering (auto) | `steering/mcp.md` | Draft-only MCP rules, loaded when the work is about MCP | loaded on demand |
| Hook: no float money | `hooks/no-float-money.json` | No float, double or decimal money (R12.1) | `hooks/logs/blocks.jsonl` |
| Hook: skeleton boundary | `hooks/skeleton-boundary.json` | Apps never touch ledger tables or deal state, never import each other (R12.2) | `hooks/logs/blocks.jsonl` |
| Hook: migration check | `hooks/migration-check.json` | Money columns are `bigInteger` ending `_minor` (R12.3) | `hooks/logs/blocks.jsonl` |
| Hook: MCP draft only | `hooks/mcp-draft-only.json` | MCP code can draft, never approve, execute or reveal a code (R12.5) | `hooks/logs/blocks.jsonl` |
| Hook: package vocabulary | `hooks/package-vocabulary.json` | No app words in `packages/` (roles.md) | `hooks/logs/blocks.jsonl` |
| Hook: after a spec task | `hooks/post-task-verify.json` | Runs the hook suite and `composer test` in each changed project (IDE and interactive; not seen firing headless) | |
| Hook: session start | `hooks/session-rules.json` | Agent hook: the rules, restated when a session starts (seen reaching the model) | live probe, see usage log |
| Hook: before a spec task | `hooks/pre-task-reminder.json` | Agent hook: red first, integer kobo, Clock only, never edit hooks | task output |
| Hook: new test file | `hooks/red-first-reminder.json` | Agent hook: show the new test failing before implementing | |
| Hook: format on save | `hooks/pint-on-save.json` | Pint on saved PHP in the two apps | |
| Hook: end of turn | `hooks/stop-gate.json` | Runs the hook suite and the tests of every changed project at the end of every turn, without asking; the verified carrier of post-task-verify | `hooks/logs/live-session-2026-11-15.txt` |
| Custom agent: builder | `agents/builder.json` | Red-first implementer with scoped shell and write permissions | |
| Custom agent: reviewer | `agents/reviewer.json` | Read-only review of a diff against the boundary, money and MCP rules | |
| Custom agent: auditor | `agents/auditor.json` | Read-only check that a ticked task or a devlog claim is backed by a test run | |
| Workflow | `workflows/deploy-and-verify.workflow.json` | Tests and hook suite, local CloudFormation render and lint (no AWS call), independent `reviewer` and `auditor` branches, then stops; the deploy is left to a person | One headless run, all steps completed; output in `../docs/workflow-runs/2026-11-17-deploy-and-verify/`. The reviewer and auditor files hold only their last message (see the tracker) |
| Power | `../powers/warden-kobo/` | Installable Agent Plugins power (three skills, read-only `warden` MCP entry) for other Laravel projects that use the package; installed locally and activated in a scratch repo, MCP tools not verified live | `../powers/warden-kobo/README.md` |
| Skill | `skills/warden-mcp-tool/SKILL.md` | How to add an MCP tool without breaking draft-only | |
| Skill | `skills/kiro-writeup/SKILL.md` | The Kiro write-up from evidence only (task 15.6) | |
| Skill | `skills/submission-checklist/SKILL.md` | Devpost requirements checked against the repo and the live sites | |
| MCP (build time) | `settings/mcp.json` | `laravel-boost`, `postgres-readonly`, `playwright`, `warden`; commands and `${ENV}` only | `packages/warden-kobo/tests/Unit/Mcp/McpSettingsTest.php` |
| MCP (the product) | `packages/warden-kobo/src/Mcp/` | "Your AI can draft. Only you can approve. Only Warden can pay." | tests in the package |

The hooks fail closed: an unreadable payload, a script crash or a missing `php` blocks the write.
They guard Kiro's file tools only; a write through the shell skips them, so the Pest arch tests in CI
(`packages/warden-kobo/tests/Arch/`) are the final gate. `docs/kiro-usage-log.md` records, per task group,
what was done with Kiro and what was done outside it.

## Permissions (set these on your machine)

Kiro CLI v3 keeps permissions outside the repository (`~/.kiro/settings/permissions.yaml`, or the per-workspace file under
`~/.kiro/workspace-roots/`), so a cloned repo cannot grant itself access. A reasonable starting set:

```yaml
rules:
  - capability: shell
    effect: allow
    match: ["php *", "composer *", "git status*", "git diff*", "git log*", "git add *", "docker compose *", "npm *", "npx *"]
  - capability: fs_write
    effect: allow
    match: ["packages/**", "waybill-safe/**", "input-run/**", "docs/**", ".kiro/specs/**"]
  - capability: fs_read
    effect: deny
    match: ["**/.env", "**/.env.*"]
    exclude: ["**/.env.example", "**/.env.testing"]
  - capability: mcp
    effect: allow
    match: ["warden/*", "laravel-boost/*", "postgres-readonly/*", "playwright/*"]
```

Kiro always asks before it writes `.kiro/hooks/**` and `.kiro/agents/**`, and never writes `.kiro/settings/**`.
That matches the rule here: never edit a hook to get past a block; fix the code.
