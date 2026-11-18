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
| Hook: tick gate | `hooks/tick-gate.json` | A task is ticked in `tasks.md` only when the tests were green on this exact tree: `post-task-verify.php` (which `stop-gate` runs) writes a fingerprint of the tree to `hooks/logs/green.json`, and a tick is refused when it differs or is missing. The tree is every file git sees except `.kiro/specs/`, `.kiro/hooks/logs/`, `docs/` and `.agents/`, so editing `tasks.md` itself never invalidates it. Un-ticking is always allowed | `hooks/logs/live-session-2026-11-17.txt`, `tests/gates.php` |
| Hook: protect kiro | `hooks/protect-kiro.json` | Agents cannot edit `.kiro/hooks/**` or `.kiroignore`, by file tool or by shell; "fix the code, never the hook; only the owner edits hooks". Also refuses shell edits to a spec's `tasks.md`, so the tick gate cannot be walked around. Known defect and pending fix: see below | `hooks/logs/live-session-2026-11-17.txt`, `tests/gates.php` |
| Hook: guard shell | `hooks/guard-shell.json` | Refuses force pushes in every spelling, any push to main or master, `--no-verify`, `gh pr merge`, `git reset --hard`, `git clean -f`, recursive `rm` outside temp and build output, SQL `DROP`/`TRUNCATE`, and `aws ... delete-*`, `s3 rb`, `s3 rm --recursive`, `bref remove`, `osls`/`serverless remove`. Every command in a chain (semicolon, `&&`, or-or, pipe) is checked. `bin/deploy`, `bref deploy`, `osls deploy` and `aws` get/describe/list pass | `hooks/logs/live-session-2026-11-17.txt`, `tests/gates.php` |
| Hook: build state | `hooks/build-state.json` | At session start prints the last 5 commits, the uncommitted file count, the open tasks of every spec, the last devlog entry, whether a tick is allowed now, and other kiro-cli processes whose working directory is this repo, so an agent does not trust memory | `hooks/logs/live-session-2026-11-17.txt` |
| Hook: after a spec task | `hooks/post-task-verify.json` | Runs the hook suite and `composer test` in each changed project (IDE and interactive; not seen firing headless) | |
| Hook: session start | `hooks/session-rules.json` | Agent hook: the rules, restated when a session starts (seen reaching the model) | live probe, see usage log |
| Hook: before a spec task | `hooks/pre-task-reminder.json` | Agent hook: red first, integer kobo, Clock only, never edit hooks | task output |
| Hook: new test file | `hooks/red-first-reminder.json` | Agent hook: show the new test failing before implementing | |
| Hook: format on save | `hooks/pint-on-save.json` | Pint on saved PHP in the two apps | |
| Hook: end of turn | `hooks/stop-gate.json` | Runs the hook suite and the tests of every changed project at the end of every turn, without asking; the verified carrier of post-task-verify. When every step passes and the tree did not change while it ran, it records `hooks/logs/green.json` for the tick gate | `hooks/logs/live-session-2026-11-15.txt`, `hooks/logs/live-session-2026-11-17.txt` |
| Custom agent: builder | `agents/builder.json` | Red-first implementer with scoped shell and write permissions | |
| Custom agent: reviewer | `agents/reviewer.json` | Read-only review of a diff against the boundary, money and MCP rules | |
| Custom agent: auditor | `agents/auditor.json` | Read-only check that a ticked task or a devlog claim is backed by a test run | |
| Custom agent: security-auditor | `agents/security-auditor.json` | Read-only attack on trust boundaries: who can act on a deal, token scope, draft-only MCP, code and secret exposure | New; live-probed for permissions only, no real task yet |
| Custom agent: ui-qa | `agents/ui-qa.json` | Drives both apps in a browser for the UI gates; writes only screenshots and defect notes | New; live-probed for permissions only, no real task yet |
| Custom agent: deployer | `agents/deployer.json` | Owns serverless.yml, bin/ and the live checks; deletes nothing, prints no secret | New; live-probed for permissions only, no real task yet |
| Custom agent: spec-keeper | `agents/spec-keeper.json` | Edits spec text and keeps tasks.md valid; never writes code | New; live-probed for permissions only, no real task yet |
| Skill: browser-qa-matrix | `skills/browser-qa-matrix/SKILL.md` | The UI gate at 1440, 1024, 390 and 360 px with the Orca browser for looking and Playwright for repeatable checks; bound to `ui-qa` | Not yet run by an agent |
| Workflow: deliver-spec-tasks | `workflows/deliver-spec-tasks.workflow.json` | builder, then skeleton, behaviour and security review lanes (opus), audit, and spec-keeper ticks only what the auditor marked DONE; loops 3 rounds then pauses | Written; not run |
| Workflow | `workflows/deploy-and-verify.workflow.json` | Tests and hook suite, local CloudFormation render and lint (no AWS call), independent `reviewer` and `auditor` branches, then stops; the deploy is left to a person | One headless run, all steps completed; output in `../docs/workflow-runs/2026-11-17-deploy-and-verify/`. The reviewer and auditor files hold only their last message (see the tracker) |
| Power | `../powers/warden-kobo/` | Installable Agent Plugins power (three skills, read-only `warden` MCP entry) for other Laravel projects that use the package; installed locally and activated in a scratch repo, MCP tools not verified live | `../powers/warden-kobo/README.md` |
| Skill | `skills/warden-mcp-tool/SKILL.md` | How to add an MCP tool without breaking draft-only | |
| Skill | `skills/kiro-writeup/SKILL.md` | The Kiro write-up from evidence only (task 15.6) | |
| Skill | `skills/submission-checklist/SKILL.md` | Devpost requirements checked against the repo and the live sites | |
| MCP (build time) | `settings/mcp.json` | `laravel-boost`, `postgres-readonly`, `playwright`, `warden`; commands and `${ENV}` only | `packages/warden-kobo/tests/Unit/Mcp/McpSettingsTest.php` |
| MCP (the product) | `packages/warden-kobo/src/Mcp/` | "Your AI can draft. Only you can approve. Only Warden can pay." | tests in the package |

The hooks fail closed: an unreadable payload, a script crash or a missing `php` blocks the write.
The write guards check Kiro's file tools only; a write through the shell skips them, so the Pest arch tests in CI
(`packages/warden-kobo/tests/Arch/`) are the final gate. `protect-kiro` and `guard-shell` also read shell commands, but they
are guardrails, not a sandbox: a command built from a variable or a script file cannot be read.
`docs/kiro-usage-log.md` records, per task group,
what was done with Kiro and what was done outside it.

### Known defects in `protect-kiro` and `guard-shell` (found 17 Nov 2026, after registration)

1. `protect-kiro.php` treats the whole command line as one unit when an interpreter is present, so
   `php artisan test && php .kiro/hooks/tests/run.php` (and `node -e ... && php .kiro/hooks/tests/run.php`) is refused.
2. Its tool matcher does not list the `delete_file` tool.
3. `guard-shell.php` reads a redirect next to an `rm` as an `rm` target, so `rm -rf node_modules 2>/dev/null` and
   `rm -r /tmp/x 2>&1` are refused.

The fix for all three is written, passes 738 checks in a scratch copy, and applies cleanly (`git apply --check`):
`docs/notes/protect-kiro-fix.patch`. The guard now blocks the agent from editing hooks, so only the owner can apply it
(`git apply docs/notes/protect-kiro-fix.patch`, then `php .kiro/hooks/tests/run.php`).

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
