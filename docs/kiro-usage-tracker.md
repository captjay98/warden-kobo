# Kiro usage tracker

One page for judges: which Kiro features this project uses, where they live, what each one enforces, and the evidence.
Evidence is a file you can open. "Seen live" means a real `kiro-cli` 3.3.0 session (`--v3`) was observed doing it.
The full Kiro narrative is in `kiro-writeup.md`; the day-by-day story is in `devlog.md`.

Generated evidence (written by hooks, not by hand):
- `.kiro/hooks/logs/blocks.jsonl`: every write a guard hook refused (162 lines on 25 Nov 2026; the 21 Nov figure in the Devpost draft was 153, and the file keeps growing).
- `.kiro/hooks/logs/sessions.jsonl`: one line per finished agent turn, with tasks ticked and open and blocks so far (482 lines on 25 Nov 2026).
- `[auto]` entries in `docs/devlog.md`: commit subjects and tasks ticked, appended by a Stop hook.
- `.kiro/hooks/logs/live-session-2026-11-15.txt`: the transcript of the first live block session.
- `.kiro/hooks/logs/live-session-2026-11-17.txt`: the transcript of the live check of tick-gate, protect-kiro, guard-shell and build-state (scratch copy). Its six block rows are also in `blocks.jsonl`, labelled `"context":"deliberate live check"`.
- `.kiro/hooks/logs/green.json` (not committed): the per-machine record of the last green run, written by `post-task-verify.php`.

## Features

| Kiro feature | Where | What it does here | Status | Evidence |
|---|---|---|---|---|
| Spec-driven development | `.kiro/specs/warden-kobo/` | Requirements (R1-R29), design, 181 task lines (179 ticked, 2 open; count with `grep -cE '^\s*- \[x\]' .kiro/specs/warden-kobo/tasks.md`) with a wave dependency graph; every task cites a requirement | In use: 179 of 181 ticked; R29 re-included and built | `tasks.md`, `docs/devlog.md` |
| Steering, always | `.kiro/steering/{product,tech,structure,boundary}.md` | The rules every session needs | Seen live: listed as always-included | front matter |
| Steering, fileMatch | `money.md`, `roles.md`, `ui.md` | Money and role rules load for package, app, migration, lang and view files; UI rules for views, CSS and e2e | Seen live: not loaded until a matching file is touched | front matter |
| Steering, auto | `mcp.md` | Loads on demand when the work is about MCP tools or servers | Seen live: offered as auto with its description | front matter |
| Hooks: guards (PreToolUse) | `.kiro/hooks/{no-float-money,skeleton-boundary,migration-check,mcp-draft-only,package-vocabulary}.json` | Refuse a write that breaks money, boundary, migration, MCP draft-only or neutral-vocabulary rules; fail closed | Seen live: 5 of 5 blocked | `blocks.jsonl`, live-session transcript, 705 checks in `tests/run.php` (91 before the 17 Nov additions) |
| Hooks: Stop | `stop-gate.json`, `session-log.json` | Run the hook suite and tests at the end of every turn, without asking; log every turn. A fully green run with an unchanged tree also records `green.json` (see tick gate) | Seen live (both); `green.json` written by the Stop hook in the 17 Nov scratch session | `sessions.jsonl`, transcripts |
| Hooks: tick gate (PreToolUse) | `.kiro/hooks/tick-gate.json` | A task is ticked in `tasks.md` only when the tests were green on this exact tree (fingerprint of every file git sees except `.kiro/specs/`, `.kiro/hooks/logs/`, `docs/`, `.agents/`; commits do not count). Un-ticking and other edits are allowed | Seen live (scratch copy, 17 Nov 2026): a tick with no green run refused; after the Stop hook recorded green, the same tick applied. Ported from the sibling project Kira | `live-session-2026-11-17.txt`, `tests/gates.php` (real fingerprint, throwaway git repo) |
| Hooks: protect kiro (PreToolUse) | `.kiro/hooks/protect-kiro.json` | Agents cannot edit `.kiro/hooks/**` or `.kiroignore` by file tool or shell; shell edits to a spec's `tasks.md` are refused so the tick gate cannot be walked around | Seen live in the scratch copy: a write to a hook script and a redirect into a hook test both refused; chained-command and `delete_file` fixes applied by owner | `live-session-2026-11-17.txt`, `tests/gates.php`, `.kiro/README.md` |
| Hooks: guard shell (PreToolUse) | `.kiro/hooks/guard-shell.json` | Refuses force pushes, pushes to main or master, `--no-verify`, `gh pr merge`, `git reset --hard`, `git clean -f`, recursive `rm` outside temp and build output, SQL DROP/TRUNCATE, destructive AWS and stack-removal commands; deploys and `aws` get/describe/list pass | Seen live in the scratch copy: force push, `rm -rf` and `aws rds delete-db-cluster` refused, `git status` and `git log` ran. In this build session it also refused three of the agent's own commands (two heredocs that contained the words `rm -rf` and `DROP TABLE` as text, and one `rm -rf` of a variable path), which are the guard's known false positives | `live-session-2026-11-17.txt`, `blocks.jsonl`, `tests/gates.php` |
| Hooks: SessionStart (command) | `.kiro/hooks/build-state.json` | Prints the last 5 commits, uncommitted count, open tasks of every spec, the last devlog entry, whether a tick is allowed and other kiro-cli processes in this repo | Seen live in the scratch copy: the model quoted the section back | `live-session-2026-11-17.txt`, `tests/gates.php` |
| Hooks: Stop, devlog | `devlog-auto.json` | New commits since the last turn become an `[auto]` entry in `docs/devlog.md`: time, subjects, tasks ticked | Script tested in a scratch repo; Stop seen firing live | `docs/devlog.md` |
| Hooks: SessionStart (agent) | `session-rules.json` | Restates the rules to the model | Seen live | usage log, second live pass |
| Hooks: PostFileCreate (agent) | `red-first-reminder.json` | Makes the agent show a new test failing first | Seen live | usage log, second live pass |
| Hooks: PostFileSave | `pint-on-save.json` | Format saved PHP in the apps | Fires live (payload has `file_path`); Pint run not yet observed | usage log |
| Hooks: PreTaskExec, PostTaskExec | `pre-task-reminder.json`, `post-task-verify.json` | Task-boundary rules and checks | NOT seen firing under headless `/spec run` (the agent ran tasks inline); kept for the IDE; Stop and SessionStart carry the same checks | usage log |
| Custom agents | `.kiro/agents/{builder,reviewer,auditor,security-auditor,ui-qa,deployer,spec-keeper}.json` | Seven agents with fixed report formats, turn budgets and deny lists. builder is the only code writer and never commits or audits itself; reviewer, auditor and security-auditor are read-only; ui-qa writes only shots and notes; deployer owns infra files and deletes nothing; spec-keeper edits spec text only | Live probes (18 Nov 2026): a read-only agent's shell redirect write first succeeded (gap), then was denied after the deny list was extended; write refusals seen for security-auditor, ui-qa, builder, deployer and spec-keeper outside their lanes. Allow lists are not whitelists under trust-all-tools; here-document writes remain an accepted, documented risk | `git log`, `.kiro/agents/` |
| Workflow | `.kiro/workflows/deploy-and-verify.workflow.json` (format: `*.workflow.json` under `.kiro/workflows/`, per kiro.dev/docs/workflows/authoring) | Four nodes: `gates` (hook suite and `composer test` in the three projects, on `wk_s20w_*` databases), `render` (`php bin/deploy --app all --render`, no AWS call), a `parallel` of `reviewer` and `auditor`, then an evidence-and-handoff step that writes the files and prints the deploy command as text. No node runs a real deploy | Run once on 17 Nov 2026 with Kiro CLI 3.4.0 (`--v3`, headless): all five steps completed. Observed: hooks 91 passed, package 884 passed (1 todo), waybill-safe 229 passed (1 skipped), input-run 260 passed (1 skipped), both templates lint clean | `.kiro/workflows/` |
| Workflow: deliver-spec-tasks, model pins, browser-qa-matrix skill | `.kiro/workflows/deliver-spec-tasks.workflow.json`, `.kiro/README.md` (models and credits), `.kiro/skills/browser-qa-matrix/SKILL.md` | On 18 Nov 2026: a build and review loop with independent lanes where only spec-keeper ticks what the auditor marked DONE; opus on reviewer and security-auditor; an Orca-plus-Playwright UI gate skill | Configured and ready | `.kiro/README.md` |
| Power | `powers/warden-kobo/` (`plugin.json`, five skills, `mcp.json`) | Agent Plugins 1.0.0 power for a developer's own Laravel project that uses the package: build an app on it, the money rules, add a draft-only MCP tool, deploy to AWS, and heist / edge landing / planned shapes | Seen live: `kiro-cli powers install` from the local path, listed in `~/.kiro/powers/installed.json`; in a 17 Nov scratch repo `kiro-cli chat --v3` activated it and listed its three skills at that time (two more were added later). Its `warden` MCP server showed no tools there (no Laravel project in the scratch directory), so the MCP part is not verified live | `powers/warden-kobo/README.md` |
| Skills | `.kiro/skills/{warden-mcp-tool,kiro-writeup,submission-checklist}/SKILL.md` | Add an MCP tool without breaking draft-only; write the Kiro write-up from evidence only; check the Devpost requirements against the repo and live sites | Seen live: all three listed by the agent | usage log |
| MCP: build time | `.kiro/settings/mcp.json` | `laravel-boost` (answers `initialize`), `postgres-readonly`, `playwright`, `warden` | Boost seen live; `warden:mcp` arrives with task 9.2 | `McpSettingsTest`, usage log |
| MCP: the product | `packages/warden-kobo/src/Mcp/` | "Your AI can draft. Only you can approve. Only Warden can pay." Read and draft tools only | Built and tested: kit, transport pipeline, audit, both app servers, the hostile agent, the Connect and AI activity drawers; live HTTPS check waits for deploy (10B.7, 11.7) | package and app tests, `e2e/` |
| Kiro Crew | worktree branches `kirocrew/task/*` | Groups 0A to 13.1 were committed on a Kiro Crew task branch, then fast-forwarded into `build` | Used: the build ran on a Kiro Crew task branch (29 step commits) | `git log` |
| Property-based testing | package tests, Eris 1.3.0 | P1, P2, P7 and more, seed printed on failure | Built; the package suite passed with WK_SEED 1, 424242 and 1999999999 (595 passed each) | `tests/Feature/*Properties*` |

## Honest gaps (kept here so nobody has to find them)

- No test is red on 18 Nov 2026 and the package has zero todos (the 9A.5 inspector test is filled in). Earlier in the build 61 were red because tests were committed ahead of their implementation; they were turned green task by task.
- Open: deployment, owner UI review, the demo video and the live checks (see `docs/kiro-writeup.md`).
- Writes made through the shell skip the write guards; the Pest arch tests are the second gate. `protect-kiro` and `guard-shell` do read shell commands, but they are guardrails, not a sandbox (a command built from a variable or a script file cannot be read).
- `guard-shell` reads a heredoc body line by line, so text inside a heredoc that looks like a destructive command is refused. Write such files with the file tools.
- `protect-kiro` was registered with a defect (see the table row and `.kiro/README.md`). Neither the 17 Nov live session nor the tests used a chained interpreter command, so it was missed; it showed up as refusals of `python3` and `node` inline commands from another session in `blocks.jsonl`, and was then reproduced with `php artisan test && php .kiro/hooks/tests/run.php`.
- The power (`powers/warden-kobo/`) is used and installed (see the Power row), but its `warden` MCP server is not verified live: it needs a Laravel project that uses the package, and the scratch directory had none. The 17 Nov A/B test (six runs) found zero violations in both conditions, so it does not show the power prevents them; it shows only a difference in how the package was used, found after the runs.

- 19 Nov 2026 finish run: the delivery workflow (tasks A to J) ran the hook suite, `ready.php` (PASS 214, FAIL 0, MANUAL 1) and the three suites on a private database. Several steps saw red runs that came from other kiro-cli sessions sharing the `wk_*_test` databases, not from code; each went green on its own `DB_DATABASE`. There is no `docs/kiro-usage-log.md`; this tracker is the usage log.

## How to check it yourself

```
php .kiro/hooks/tests/run.php          # every hook, every payload shape, fail-closed cases
php .kiro/hooks/tests/ready.php        # the whole .kiro: spec, hooks, agents, skills, MCP, repo
kiro-cli agent list                    # builder and reviewer appear as workspace agents (v3 format)
cat .kiro/hooks/logs/blocks.jsonl      # real refused writes
```

## Landing redesign, outside Kiro (S25)

Landing page design drafted by the agy CLI, Gemini 4 Hydrogen (medium), outside Kiro, on the owner's instruction; Kiro agents reconciled tests, truthfulness and layout; the diff is in commit 92685d8.
