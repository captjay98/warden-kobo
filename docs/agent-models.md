# Agent models and credits

Set 18 Nov 2026, following Tatsuniya's `docs/agent-models.md`. `reviewer` and `security-auditor` run on `claude-opus-5.5` (2.00x credits); every other agent has no `model` field and uses `auto` (1.00x). Ids come from `kiro-cli chat --list-models`.

- Agent field: `model`. Workflow step field: `modelId`, set on the same agents in `deploy-and-verify` and `deliver-spec-tasks`. Both agents validate with `kiro-cli agent validate`. Precedence against a session-level model is UNVERIFIED, and no run has used the pins yet.
- Cost: `deliver-spec-tasks` calls opus four times per round (skeleton, behaviour, security, aggregate), up to 3 rounds per batch. To cut it, remove the `model` line from an agent.
- Owner patch for a hook integrity manifest: `docs/owner-patches/hook-manifest/`. Not applied; applying it is the owner's step.
- Why no conductor agent or run ledger (Tatsuniya has both): this build is driven from one session by the owner, `tasks.md` is the ledger and `tick-gate` refuses a tick without a green run. The deploy-and-verify and deliver-spec-tasks recipes cover the repeated flows.
