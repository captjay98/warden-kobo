// Gives Agent Bala (0003) a caretaker link to Landlord Musa (0002) and an agent link to Landlord Ngozi (0004), through the API.
import { call, login } from './api.mjs';
const bala = await login('08030000003');
for (const [landlord, kind] of [['08030000002', 'caretaker'], ['08030000004', 'agent']]) {
  const t = await login(landlord);
  const i = await call('POST', '/agents/invite', t, { phone: '08030000003', kind });
  console.log(landlord, kind, 'invite', i.s, JSON.stringify(i.j?.data ?? i.j?.error?.message));
  const pend = (await call('GET', '/agents/invites', bala)).j?.data ?? [];
  console.log('pending', JSON.stringify(pend));
  for (const p of pend) console.log('accept', p.id, (await call('POST', `/agents/invites/${p.id}/accept`, bala)).s);
}
console.log(JSON.stringify((await call('GET', '/me', bala)).j?.data?.user?.carrier_links));
