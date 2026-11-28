import { call, login } from './api8.mjs';
for (const p of ['08030000002','08030000093','08030000004']) { const t=await login(p); const u=(await call('GET','/me',t)).j.data.user; console.log(p,u.name,'|',u.payout_label,'|',u.meter_label); }
