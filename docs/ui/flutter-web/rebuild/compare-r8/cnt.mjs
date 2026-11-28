import { call, login } from './api8.mjs';
for (const [n,p] of [['tenant Amina','08030000001'],['caretaker Musa','08030000002'],['Bala','08030000003'],['Ngozi','08030000004'],['Hauwa','08030000005'],['Chinedu','08030000093']]) {
 const t=await login(p); const r=await call('GET','/lettings',t); const D=r.j.data; const L=Array.isArray(D)?D:(D.lettings??D.data??Object.values(D).find(Array.isArray)); const open=L.filter(x=>x.is_open);
 console.log(n,'total',L.length,'open',open.length,'held open minor',open.reduce((a,x)=>a+x.total_hold_minor,0),'closed',L.length-open.length, 'states closed', JSON.stringify([...new Set(L.filter(x=>!x.is_open).map(x=>x.deal_state+'/'+x.transfer?.state))]));
}
