import { call, login, base } from './api8.mjs';
const bala = await login('08030000003');
const L = { ...base, title: 'P', state:'LA', city:'Lagos', street_address: '9 Probe Rd', agency_fee_minor: 0, agency_fee_bps: 2500, landlord_phone: '08030000004' };
const l = await call('POST','/listings',bala,L); console.log('listing', l.s, JSON.stringify(l.j?.data).slice(0,200));
const r = await call('POST','/lettings',bala,{ listing_id: l.j.data.id, tenant_phone:'08030000001', tenancy_start_date:'2029-03-01', tenancy_end_date:'2030-02-28' });
console.log('letting', r.s, r.j?.error?.code ?? 'ok', JSON.stringify(r.j?.error?.fields ?? r.j?.data?.agency_fee_minor).slice(0,200), (r.j?.error?.message??'').slice(0,160));
