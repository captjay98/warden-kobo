# Kiro usage tracker

One page for judges: which Kiro features this project uses, where they live, what each one enforces, and the evidence.
Evidence is a file you can open. "Seen live" means a real `kiro-cli` 3.3.0 session (`--v3`) was observed doing it.
The honest per-task story is in `kiro-usage-log.md`; the day-by-day story is in `devlog.md`.

Generated evidence (written by hooks, not by hand):
- `.kiro/hooks/logs/blocks.jsonl`: every write a guard hook refused.
- `.kiro/hooks/logs/sessions.jsonl`: one line per finished agent turn, with tasks ticked and open and blocks so far.
- `[auto]` entries in `docs/devlog.md`: commit subjects and tasks ticked, appended by a Stop hook.
- `.kiro/hooks/logs/live-session-2026-11-15.txt`: the transcript of the first live block session.

## Features

| Kiro feature | Where | What it does here | Status | Evidence |
|---|---|---|---|---|
| Spec-driven development | `.kiro/specs/warden-kobo/` | Requirements (R1-R20), design, 146 tasks with a 63-wave dependency graph; every task cites a requirement | In use: 33 of 146 ticked | `tasks.md`, `docs/spec-issues.md` |
| Steering, always | `.kiro/steering/{product,tech,structure,boundary}.md` | The rules every session needs | Seen live: listed as always-included | front matter |
| Steering, fileMatch | `money.md`, `roles.md`, `ui.md` | Money and role rules load for package, app, migration, lang and view files; UI rules for views, CSS and e2e | Seen live: not loaded until a matching file is touched | front matter |
| Steering, auto | `mcp.md` | Loads on demand when the work is about MCP tools or servers | Seen live: offered as auto with its description | front matter |
| Hooks: guards (PreToolUse) | `.kiro/hooks/{no-float-money,skeleton-boundary,migration-check,mcp-draft-only,package-vocabulary}.json` | Refuse a write that breaks money, boundary, migration, MCP draft-only or neutral-vocabulary rules; fail closed | Seen live: 5 of 5 blocked | `blocks.jsonl`, live-session transcript, 91 cases in `tests/run.php` |
| Hooks: Stop | `stop-gate.json`, `session-log.json` | Offer the hook suite and tests at the end of a turn; log every turn | Seen live (both) | `sessions.jsonl`, transcript |
| Hooks: Stop, devlog | `devlog-auto.json` | New commits since the last turn become an `[auto]` entry in `docs/devlog.md`: time, subjects, tasks ticked | Script tested in a scratch repo; Stop seen firing live | `docs/devlog.md` |
| Hooks: SessionStart (agent) | `session-rules.json` | Restates the rules to the model | Seen live | usage log, second live pass |
| Hooks: PostFileCreate (agent) | `red-first-reminder.json` | Makes the agent show a new test failing first | Seen live | usage log, second live pass |
| Hooks: PostFileSave | `pint-on-save.json` | Format saved PHP in the apps | Fires live (payload has `file_path`); Pint run not yet observed | usage log |
| Hooks: PreTaskExec, PostTaskExec | `pre-task-reminder.json`, `post-task-verify.json` | Task-boundary rules and checks | NOT seen firing under headless `/spec run` (the agent ran tasks inline); kept for the IDE; Stop and SessionStart carry the same checks | usage log |
| Custom agents | `.kiro/agents/{builder,reviewer,auditor}.json` | Red-first builder that never commits and never audits itself (uses the workspace MCP servers); read-only reviewer for diffs; read-only auditor that checks ticks and claims against test runs | Seen live: builder wrote, reviewer refused the same write; all three validate as v3 agents | `kiro-cli agent list` |
| Skills | `.kiro/skills/{warden-mcp-tool,kiro-writeup,submission-checklist}/SKILL.md` | Add an MCP tool without breaking draft-only; write the Kiro write-up from evidence only; check the Devpost requirements against the repo and live sites | Seen live: all three listed by the agent | usage log |
| MCP: build time | `.kiro/settings/mcp.json` | `laravel-boost` (answers `initialize`), `postgres-readonly`, `playwright`, `warden` | Boost seen live; `warden:mcp` arrives with task 9.2 | `McpSettingsTest`, usage log |
| MCP: the product | `packages/warden-kobo/src/Mcp/` | "Your AI can draft. Only you can approve. Only Warden can pay." Read and draft tools only | Kit built; transport and registry still open (9B) | package tests |
| Kiro Crew | worktree branches `kirocrew/task/*` | Groups 0A to 13.1 were committed on a Kiro Crew task branch, then fast-forwarded into `build` | Used: the build ran on a Kiro Crew task branch (29 step commits) | `git log` |
| Property-based testing | package tests, Eris 1.3.0 | P1, P2, P7 and more, seed printed on failure | Partly built; P3, P4, P9 and P1-full are red | `tests/Feature/*Properties*` |

## Honest gaps (kept here so nobody has to find them)

- 61 package tests are red: tests were committed ahead of their implementation (`Escrow`, `PayoutPlanner`, `JudgeSignup`, the UI scanners).
- Writes made through the shell skip every hook; the Pest arch tests are the second gate.
- Powers are not used. Nothing in this repo needs one.

## How to check it yourself

```
php .kiro/hooks/tests/run.php          # every hook, every payload shape, fail-closed cases
php .kiro/hooks/tests/ready.php        # the whole .kiro: spec, hooks, agents, skills, MCP, repo
kiro-cli agent list                    # builder and reviewer appear as workspace agents (v3 format)
cat .kiro/hooks/logs/blocks.jsonl      # real refused writes
```
