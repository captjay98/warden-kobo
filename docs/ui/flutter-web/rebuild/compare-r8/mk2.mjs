import { call } from './api8.mjs';
const t=(await call('POST','/auth/login',null,{phone:'08030000092',password:'maigida-local-1'})).j.data.token;
const b=(await call('GET','/banks',t)).j.data; console.log(JSON.stringify(b).match(/\{[^{}]*Access[^{}]*\}/g));
for (const [bank,an] of [['044','Musa Bello'],['044','Alhaji Musa Bello']]) { const r=await call('POST','/verifications/bank',t,{bank,account_number:'0041928821',nin:'12345678901',account_name:an}); console.log(bank,an,r.s,r.j?.error?.message??'ok'); if(r.s<300)break;}
const m=await call('POST','/verifications/property/meter',t,{disco:'kaduna-electric',meter_number:'041199887755'}); console.log('meter',m.s);
