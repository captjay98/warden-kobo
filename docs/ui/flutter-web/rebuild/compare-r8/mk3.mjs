import { call } from './api8.mjs';
const t=(await call('POST','/auth/login',null,{phone:'08030000092',password:'maigida-local-1'})).j.data.token;
for (const a of ['0041928821','0123456789']) { const r=await call('POST','/verifications/bank/resolve',t,{bank:'044',account_number:a}); console.log(a,JSON.stringify(r.j).slice(0,300)); }
