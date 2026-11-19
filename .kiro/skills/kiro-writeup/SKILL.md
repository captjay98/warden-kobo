---
name: kiro-writeup
description: Write the "how we used Kiro" section of the Devpost submission or the README from the repo's own evidence. Use for task 15.6, or whenever someone asks how Kiro was used on Warden + Kobo.
---

# Kiro write-up

Facts only. Every sentence points at a file, a log line, a commit or a command output. No evidence, no sentence.

## Sources, in this order

1. `docs/kiro-usage-tracker.md`: the feature table and its statuses ("seen live", "not seen firing headless").
2. `.kiro/hooks/logs/blocks.jsonl`: real refused writes (hook, rule, file, message, time). Count them with `wc -l`.
3. `.kiro/hooks/logs/sessions.jsonl` and the `[auto]` entries in `docs/devlog.md`: what each session moved (ticks, blocks).
4. `docs/devlog.md` `[live]` entries and the "done outside Kiro" rows of `docs/kiro-usage-tracker.md`: what happened and what was done outside Kiro.
5. `git log`: which work came from Kiro Crew task branches, which from spec tasks, which by hand.
6. `.kiro/` itself and `php .kiro/hooks/tests/ready.php` output.

## Structure (Skeleton Crew entry)

- **The skeleton and its two apps:** one package (Kobo, Warden, Escrow), WaybillSafe and InputRun, and how the spec kept the package neutral.
- **Spec:** requirements R1 to R29, design, the task plan with its dependency graph; how many tasks are ticked, counted from `tasks.md` at the time of writing (`grep -cE '^\s*- \[x\]'` and `'^\s*- \[ \]'`), never copied from an older document; the spec errors found while building (logged during the build; the committed log is in git history, `git show 86c69fb:docs/spec-issues.md`).
- **Steering:** each file and its inclusion mode, and one moment a rule changed the agent's output, with evidence.
- **Hooks:** each guard, the rule it enforces, and one real block quoted from `blocks.jsonl`. Then the lifecycle hooks (Stop, SessionStart, file hooks) and what they log.
- **Agents and skills:** each agent, its tool limits, and an artifact it produced.
- **Power:** `powers/warden-kobo/` (Agent Plugins power: `plugin.json`, three skills, `mcp.json`), installed from its local path and listed in `~/.kiro/powers/installed.json`; say what was seen live and what was not (its MCP server, per the tracker's Power row). Powers ARE used; never write that they are not.
- **MCP, two ways:** build-time servers in `.kiro/settings/mcp.json`; the product's draft-only MCP ("Your AI can draft. Only you can approve. Only Warden can pay."), the `mcp-draft-only` hook blocks, the hostile agent.
- **Property tests:** P1 to P9, the library, a seed.
- **What was not done in Kiro, and what did not work:** name it plainly (for example the task hooks not firing headless).

## Never

- Invent a block, a count, a quote or a test result.
- State a ticked-task count you did not just count from `tasks.md`.
- Say a hook "caught" something unless it is in `blocks.jsonl`.
- Say a feature was "seen live" unless the tracker says so.
