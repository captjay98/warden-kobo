// Round 4 journey over the HTTP API (the same endpoints the app calls). Secrets are read into the process, never printed.
import { createHmac } from 'node:crypto';
import { execFileSync } from 'node:child_process';
const API = 'http://127.0.0.1:8210/api/v1';
const PW = 'maigida-local-1';
const secret = execFileSync('php', ['artisan', 'tinker', '--execute=echo config("mai-gida.payments.webhook_secret");'], { cwd: '/Users/captjay98/projects/warden-kobo/mai-gida' }).toString().trim().split('\n').pop();
async function call(method, path, token, body, headers = {}) {
  const r = await fetch(API + path, { method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}), ...headers }, body: body === undefined ? undefined : (typeof body === 'string' ? body : JSON.stringify(body)) });
  let j = null; try { j = await r.json(); } catch { /* none */ }
  return { s: r.status, j };
}
const login = async (p) => (await call('POST', '/auth/login', null, { phone: p, password: PW })).j.data.token;
const step = (n, r, pick) => console.log(n, r.s, JSON.stringify(pick ? pick(r.j) : r.j).slice(0, 400));
const [tenant, landlord, agent] = await Promise.all([login('08030000001'), login('08030000002'), login('08030000003')]);
const MG = '/Users/captjay98/projects/warden-kobo/mai-gida';
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { cwd: MG }).toString().trim().split('\n').pop();
const today = new Date(); const iso = (d) => d.toISOString().slice(0, 10);
const start = new Date(today.getTime() + (7 + 365 * (3 + Math.floor(Math.random() * 20))) * 864e5); const end = new Date(start.getTime() + 365 * 864e5);
let r = await call('POST', '/listings', agent, { title: 'R4 journey 2-bed', state: 'KD', city: 'Kaduna', neighborhood: 'Barnawa GRA', street_address: String(Date.now() % 9000 + 100) + ' Journey Road', bedrooms: 2, rent_minor: 120000000, agency_fee_minor: 12000000, legal_fee_minor: 0, caution_minor: 0, landlord_phone: '08030000002' });
step('0 agent posts listing', r, (j) => j.data?.id ?? j);
const listingId = r.j?.data?.id; if (!listingId) process.exit(0);
r = await call('POST', '/lettings', agent, { listing_id: listingId, tenant_phone: '08030000001', tenancy_start_date: iso(start), tenancy_end_date: iso(end) });
step('1 agent drafts', r, (j) => j.data ? { ref: j.data.ref, st: j.data.status ?? j.data.state } : j);
const ref = r.j?.data?.ref; if (!ref) process.exit(0);
console.log('REF', ref);
r = await call('POST', `/lettings/${ref}/landlord-lock`, landlord, {}); step('2 landlord locks', r, (j) => j.data ? { st: j.data.status ?? j.data.state } : j);
r = await call('POST', `/lettings/${ref}/checkout`, tenant, {}); step('3 tenant checkout', r, (j) => j.data ? { n: j.data.account_number, exp: j.data.expected_display, st: j.data.status, exp_at: j.data.expires_at, t: j.data.transfer } : j);
const expected = r.j?.data?.expected_minor;
const providerRef = tinker(`echo App\\Models\\VirtualAccount::query()->where("letting_id", DB::table("lettings")->where("ref","${ref}")->value("id"))->orderByDesc("id")->value("provider_ref");`);
const hook = (id, amount) => { const raw = JSON.stringify({ event: 'charge.success', data: { id, reference: providerRef, amount, status: 'success' } }); return call('POST', '/webhooks/nip', null, raw, { 'x-paystack-signature': createHmac('sha512', secret).update(raw).digest('hex') }); };
const part = Math.floor(expected * 0.4);
r = await hook(9100000 + Math.floor(Math.random() * 1e5), part); step('4a part payment 40%', r, (j) => j.data ?? j);
r = await call('GET', `/lettings/${ref}`, tenant); step('4b state after part', r, (j) => j.data ? { st: j.data.status ?? j.data.state, deal: j.data.deal_state, tr: j.data.transfer } : j);
if (process.env.STOP === '4') process.exit(0);
r = await hook(9200000 + Math.floor(Math.random() * 1e5), expected - part); step('4c rest', r, (j) => j.data ?? j);
r = await call('GET', `/lettings/${ref}`, tenant); step('4d state after rest', r, (j) => j.data ? { st: j.data.status ?? j.data.state, deal: j.data.deal_state } : j);
const tryEach = async (label, path, body = {}) => {
  for (const [who, tok] of [['landlord 02', landlord], ['agent 03', agent], ['tenant 01', tenant]]) {
    const x = await call('POST', path, tok, body);
    console.log(label, who, x.s, JSON.stringify(x.j?.data ? { st: x.j.data.status ?? x.j.data.state, deal: x.j.data.deal_state, keys: Object.keys(x.j.data).slice(0, 12) } : (x.j?.error ?? x.j)).slice(0, 260));
    if (x.s < 300) return x;
  }
  return null;
};
await tryEach('5 flat-ready (landlord marks keys ready)', `/lettings/${ref}/flat-ready`);
await tryEach('5c keys-ready (arrival)', `/lettings/${ref}/keys-ready`);
r = await call('GET', `/lettings/${ref}`, tenant); step('5b after keys-ready', r, (j) => j.data ? { deal: j.data.deal_state, window: j.data.pickup_window ?? j.data.window ?? null } : j);
r = await call('POST', `/lettings/${ref}/extend`, tenant, {}); step('6a tenant extend 48h', r, (j) => j.data ?? j.error);
r = await call('POST', `/lettings/${ref}/extend`, tenant, {}); step('6b extend again (must refuse)', r, (j) => j.data ?? j.error);
r = await call('POST', `/lettings/${ref}/codes/reveal`, tenant, {}); step('8 tenant reveals codes (keys only)', r, (j) => j.data ? Object.keys(j.data) : j.error);
const codes = r.j?.data;
console.log('codes shape', JSON.stringify(codes && Object.fromEntries(Object.entries(codes).map(([k, v]) => [k, typeof v === 'string' ? `str(${v.length})` : typeof v]))));
const rel = codes && (codes.release_code ?? codes.release ?? codes.codes?.release);
const keyName = 'release';
if (rel) { const x = await tryEach('9 submit release code', `/lettings/${ref}/codes/submit`, { code: String(rel), kind: 'release', key: `r4-${ref}` }); }
r = await call('GET', `/lettings/${ref}`, tenant); step('10 final', r, (j) => j.data ? { deal: j.data.deal_state } : j);
