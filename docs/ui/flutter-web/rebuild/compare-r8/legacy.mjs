import { call, login, mk } from './api8.mjs';
const musa = await login('08030000002');
console.log('musa carrier_links', JSON.stringify((await call('GET','/me',musa)).j.data.user.carrier_links));
await mk('legacy-musa-fee-for-Ngozi', musa, { agency_fee_minor: 12000000, landlord_phone: '08030000004' });
await mk('legacy-musa-fee0-for-Ngozi', musa, { agency_fee_minor: 0, landlord_phone: '08030000004' });
