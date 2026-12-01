// Closing fixes: which dev lettings are funded or dispatched, and who plays which part. Prints refs and states, never tokens.
import { call, login } from '../fix-7-flutter/api.mjs';
for (const p of ['08030000001', '08030000002', '08030000003', '08030000004', '08030000005']) {
  const t = await login(p);
  if (!t) { console.log(p, 'no login'); continue; }
  const list = (await call('GET', '/lettings', t)).j?.data;
  const rows = (Array.isArray(list) ? list : list?.lettings || []).filter((l) => ['funded', 'dispatched', 'arrived'].includes(l.deal_state));
  console.log(p, rows.map((l) => `${l.ref}:${l.deal_state}:${l.my_role}:tenant=${l.tenant_user_id}`).join(' '));
}
