// Fix 10: who can see which letting in what state on the dev server. Prints refs and states, never tokens.
import { call, login } from '../fix-7-flutter/api.mjs';
for (const p of ['08030000001', '08030000002', '08030000003', '08030000004', '08030000005', '08030000006']) {
  const t = await login(p);
  if (!t) { console.log(p, 'no login'); continue; }
  const me = (await call('GET', '/me', t)).j?.data?.user;
  const list = (await call('GET', '/lettings', t)).j?.data;
  const rows = (Array.isArray(list) ? list : list?.lettings || []).slice(0, 12).map((l) => `${l.ref}:${l.deal_state}:${l.my_role || ''}:recv=${l.tenant_keys_received_at ? 'y' : 'n'}`);
  console.log(p, me?.name, me?.kind, rows.join(' '));
}
