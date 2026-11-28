import { call, login, base } from './api8.mjs';
const musa = await login('08030000002'), bala = await login('08030000003');
const me = (await call('GET','/me',musa)).j.data.user; console.log('musa payout', JSON.stringify(me.payout_account ?? me.payout ?? Object.keys(me)).slice(0,300));
const L = { ...base, title: 'P', street_address: '1 Probe Rd', agency_fee_minor: 0, landlord_phone: '08030000004' };
let r = await call('POST','/listings',bala,{ ...L, agency_fee_minor: 0, agency_fee_bps: 2500 }); console.log('bps 25% KD', r.s, r.j?.error?.code ?? 'ok', (r.j?.error?.message ?? '').slice(0,150));
r = await call('POST','/listings',bala,{ ...L, state:'LA', city:'Lagos', agency_fee_bps: 2500 }); console.log('bps 25% Lagos', r.s, r.j?.error?.code ?? 'ok', (r.j?.error?.message ?? '').slice(0,150));
