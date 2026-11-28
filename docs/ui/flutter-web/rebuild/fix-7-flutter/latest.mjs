import { call, login } from './api.mjs';
const t = await login(process.argv[2]); const l = (await call('GET', '/lettings', t)).j?.data;
const rows = Array.isArray(l) ? l : l?.lettings ?? [];
const r = rows[0] ?? {}; console.log(r.ref, 'fee_minor', r.agency_fee_minor, r.agency_fee_display, 'hold', r.total_hold_display, 'rent', r.rent_display, 'listing', r.listing_id);
