import { call, login } from './api.mjs';
for (const p of process.argv.slice(2)) {
  const t = await login(p); const l = (await call('GET', '/lettings', t)).j?.data;
  const rows = Array.isArray(l) ? l : l?.lettings ?? [];
  console.log(p, rows.length, 'open', rows.filter((r) => r.is_open).length);
  for (const r of rows.slice(0, 12)) console.log(' ', r.ref, r.deal_state, 'open=' + r.is_open, r.total_hold_display, r.unit_label, r.transfer?.state, r.next_action);
}
