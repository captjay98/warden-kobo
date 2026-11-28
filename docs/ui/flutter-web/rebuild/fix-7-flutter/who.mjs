import { call, login } from './api.mjs';
for (const p of ['08030000001','08030000002','08030000003','08030000004','08030000005','08030000006']) {
  const t = await login(p); if (!t) { console.log(p, 'no login'); continue; }
  const me = (await call('GET', '/me', t)).j?.data?.user;
  const inv = (await call('GET', '/agents/invites', t)).j?.data;
  const ag = (await call('GET', '/agents', t)).j?.data;
  console.log(p, me?.name, JSON.stringify(me?.carrier_links), 'invites', JSON.stringify(inv), 'agents', JSON.stringify(ag));
}
