// Seeds what the screens need, through the API only: a long-place letting for tenant Hauwa (0005) and two pending invites for her.
import { call, login } from './api.mjs';
const musa = await login('08030000002'), ngozi = await login('08030000004');
const iso = (d) => d.toISOString().slice(0, 10);
const y = 60 + Math.floor(Math.random() * 30);
const start = new Date(Date.UTC(2026 + y, 2, 3)), end = new Date(Date.UTC(2027 + y, 2, 2));
const l = await call('POST', '/listings', musa, { title: 'Fix7 long place', state: 'KD', city: 'Kaduna', neighborhood: 'Barnawa Extension Phase Two Estate', unit_label: 'Flat b24c', street_address: String(Date.now() % 9000 + 100) + ' Fix7 Road', bedrooms: 2, rent_minor: 120000000, agency_fee_minor: 0, legal_fee_minor: 0, caution_minor: 0 });
console.log('listing', l.s, l.j?.data?.id, JSON.stringify(l.j?.error?.message ?? ''));
const d = await call('POST', '/lettings', musa, { listing_id: l.j?.data?.id, tenant_phone: '08030000005', tenancy_start_date: iso(start), tenancy_end_date: iso(end) });
console.log('letting', d.s, d.j?.data?.ref, JSON.stringify(d.j?.error?.message ?? ''));
console.log('invite caretaker by Ngozi', (await call('POST', '/agents/invite', ngozi, { phone: '08030000005', kind: 'caretaker' })).s);
console.log('invite agent by Musa', (await call('POST', '/agents/invite', musa, { phone: '08030000005', kind: 'agent' })).s);
