import { sess, kb, go, shot, browser } from './ui6.mjs';
import { call, login, mk } from './api8.mjs';
const txt = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 1100));
const bala = await login('08030000003'), chin = await login('08030000093');
console.log('--- item 2 server');
await mk('bala-agent-for-Ngozi-fee', bala, { agency_fee_minor: 12000000, landlord_phone: '08030000004' });
const bm = await mk('bala-for-Musa-fee-REFUSED?', bala, { agency_fee_minor: 12000000, landlord_phone: '08030000002' });
const bm0 = await mk('bala-caretaker-for-Musa-fee0', bala, { agency_fee_minor: 0, landlord_phone: '08030000002' });
const ln = await mk('landlord-own-Chinedu', chin, { agency_fee_minor: 0 });
const ids = {}; for (const [k, r] of Object.entries({ ln, bm0 })) ids[k] = r.j?.data?.id;
const list = (await call('GET','/listings',bala)).j; console.log('listing ids', JSON.stringify(ids));
const t = await sess('08030000001');
for (const [n, id] of [['landlord', ids.ln], ['caretaker', 59], ['caretakerBala', ids.bm0]]) { await go(t, `#/explore/${id}`, 4000); await shot(t, `m-flat-${n}`); console.log('FLAT', n, id, await txt(t)); }
