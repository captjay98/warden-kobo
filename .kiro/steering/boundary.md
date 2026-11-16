---
inclusion: always
---

# Skeleton boundary

- Apps use the package only through its facades and public classes: Warden, Kobo, Escrow, Clock, the MCP kit. They never write ledger tables, never bypass Warden::execute(), and never re-implement ledger, gate or state-machine logic.
- Neither app imports code from the other. Shared behaviour belongs in packages/.
- MCP is a draft-only second door: tools, resources and prompts may read, explain, preview, or create, revise and cancel open drafts. They never reference approval, execution, ledger-write or escrow-event classes. Approval is always a person, never a bearer token.
- Release and Reject codes are stored hashed and never appear in logs, audit rows, MCP output or Livewire state.
- Hooks (.kiro/hooks) enforce this on every file write. Never edit hooks, their scripts or tests to get past a block; fix the code.

## Acting on a deal (R22)

- Apps act on a deal only through `PartyGate` (`apply`, `approve`, `cancelDraft`, and the code wrappers). They never call `Escrow::apply`, `Warden::approve` or `Warden::cancelDraft` themselves, and never read a role from the request.
- Apps never write `deal_parties`, `wk_party_log`, `wk_grants`, `wk_invites`, `wk_carrier_links`, `wk_payout_accounts` or `wk_phone_codes`.
- No invite token, buyer link or verification code appears in a log line, an audit row, an MCP result or a Livewire snapshot.
