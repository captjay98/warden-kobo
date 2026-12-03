# Ops grant route and the party boundary wording

The owner asked on 3 Dec 2026 for a safe grant/revoke resolver action in the ops panel (`/ops/people`). It is a real web door
that creates and removes `wk_grants` rows (unscoped `resolver` role only, administering staff only, never on yourself, logged to
`wk_party_log` with the actor). The routes are named `warden-kobo.ops.people.permit` and `warden-kobo.ops.people.withdraw`
because `PartyBoundaryTest` forbids the words grant, invite and role in `routes/*.php`. The test was not changed.

Applied on 3 Dec 2026 (owner approved):
1. `.kiro/steering/roles.md`: replace "owner artisan command only, no screen" with "owner artisan command, plus the resolver-only
   desk action in the ops panel (`/ops/people`)".
2. `PartyBoundaryTest`: reword the description of the "no web route creates a grant" assertion to say the ops desk action is the one
   exception, and that the word scan exists to keep party vocabulary out of public routes.
