// Fix 10: move the dev letting MG-KD-F71B9D one step so the arrival screens have real data. Step "flat-ready"
// is the landlord's own call. Prints the status only; no token, no code.
import { call, login } from '../fix-7-flutter/api.mjs';
const ref = process.argv[2] || 'MG-KD-F71B9D';
const step = process.argv[3] || 'flat-ready';
const who = { 'flat-ready': '08030000002', 'keys-ready': '08030000003', 'keys-received': '08030000001' }[step];
const t = await login(who);
const r = await call('POST', `/lettings/${ref}/${step}`, t, {});
console.log(step, r.s, JSON.stringify(r.j?.error || r.j?.data || {}).slice(0, 200));
const d = (await call('GET', `/lettings/${ref}`, await login('08030000001'))).j?.data;
console.log('deal_state', d?.deal_state, 'received', d?.tenant_keys_received_at, 'hold_months', d?.hold_months_estimate, 'arrival', JSON.stringify(d?.arrival));
