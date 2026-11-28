import { call } from './api8.mjs';
const phone = '08030000093';
let r = await call('POST','/auth/register',null,{name:'Chinedu Eze',phone,password:'maigida-local-1'}); console.log('reg',r.s,r.j?.error?.message??'');
const tok = r.j?.data?.token ?? r.j?.data?.access_token;
if(!tok){console.log(JSON.stringify(r.j).slice(0,300));process.exit(1);}
const inbox = JSON.stringify((await call('GET','/inbox',tok)).j.data); const m = inbox.match(/\b(\d{6})\b/);
r = await call('POST','/auth/otp/verify',tok,{code:m[1]}); console.log('otp',r.s);
r = await call('POST','/verifications/bank',tok,{bank:'044',account_number:'0041928821',nin:'12345678901',account_name:'Chinedu Eze'}); console.log('bank',r.s,r.j?.error?.message??'');
r = await call('POST','/verifications/property/meter',tok,{disco:'kaduna-electric',meter_number:'041199887744'}); console.log('meter',r.s,r.j?.error?.message??'');
