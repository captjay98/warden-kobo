import { call, login } from './api8.mjs';
const ref='MG-KD-9C073C';
for (const [n,p] of [['tenant','08030000001'],['landlord','08030000093'],['caretaker','08030000002']]) {
 const t=await login(p); const r=await call('GET','/lettings/'+ref,t); const d=r.j?.data;
 console.log(n,r.s,JSON.stringify({state:d?.state,fee:d?.agency_fee_minor,hold:d?.total_hold_minor,rent:d?.rent_minor,is_open:d?.is_open,payout:d?.payout??d?.payouts??d?.receipt}).slice(0,700));
 if(n==='tenant') console.log(Object.keys(d).join(','));
}
