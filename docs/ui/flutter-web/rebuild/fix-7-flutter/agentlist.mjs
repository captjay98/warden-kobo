import { call, login } from './api.mjs';
const t = await login('08030000003');
const r = await call('POST', '/listings', t, { title: 'Fix7 agent flat', state: 'KD', city: 'Kaduna', neighborhood: 'Barnawa GRA', street_address: String(Date.now() % 9000 + 100) + ' Fix7 Agent Rd', bedrooms: 2, rent_minor: 120000000, agency_fee_bps: 1000, agency_fee_minor: 0, legal_fee_minor: 0, caution_minor: 0, landlord_phone: '08030000004' });
console.log(r.s, r.j?.data?.id, JSON.stringify(r.j?.data?.listed_by), JSON.stringify(r.j?.data?.landlord), r.j?.error?.message ?? '');
