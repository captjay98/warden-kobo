// Round 6 setup over the API: (1) letting P (part payment only, for screen 11 STILL TO SEND), (2) letting A+B overlap -> B ends refund_due.
// Prints refs only. Secrets stay in the process.
import { createHmac } from 'node:crypto';
import { execFileSync } from 'node:child_process';
const API = 'http://127.0.0.1:8210/api/v1';
const PW = 'maigida-local-1';
const MG = '/Users/captjay98/projects/warden-kobo/mai-gida';
const secret = execFileSync('php', ['artisan', 'tinker', '--execute=echo config("mai-gida.payments.webhook_secret");'], { cwd: MG }).toString().trim().split('\n').pop();
const tinker = (code) => execFileSync('php', ['artisan', 'tinker', '--execute', code], { cwd: MG }).toString().trim().split('\n').pop();
async function call(method, path, token, body, headers = {}) {
  const r = await fetch(API + path, { method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}), ...headers }, body: body === undefined ? undefined : (typeof body === 'string' ? body : JSON.stringify(body)) });
  let j = null; try { j = await r.json(); } catch { /* none */ }
  return { s: r.status, j };
}
const login = async (p) => (await call('POST', '/auth/login', null, { phone: p, password: PW })).j.data.token;
const [tenant, landlord, agent, tenant2] = await Promise.all([login('08030000001'), login('08030000002'), login('08030000003'), login('08030000005')]);
const iso = (d) => d.toISOString().slice(0, 10);
const yr = () => (process.argv[3] ? Number(process.argv[3]) : 3 + Math.floor(Math.random() * 40));
async function mk(label, tenantPhone, start, end, listingId) {
  let id = listingId;
  if (!id) {
    const r = await call('POST', '/listings', agent, { title: 'R6 ' + label, state: 'KD', city: 'Kaduna', neighborhood: 'Barnawa GRA', street_address: String(Date.now() % 9000 + 100) + ' R6 Road', bedrooms: 2, rent_minor: 120000000, agency_fee_minor: 12000000, legal_fee_minor: 0, caution_minor: 0, landlord_phone: '08030000002' });
    id = r.j?.data?.id; console.log(label, 'listing', r.s, id);
  }
  const r = await call('POST', '/lettings', agent, { listing_id: id, tenant_phone: tenantPhone, tenancy_start_date: iso(start), tenancy_end_date: iso(end) });
  console.log(label, 'draft', r.s, r.j?.data?.ref ?? JSON.stringify(r.j).slice(0, 200));
  return { id, ref: r.j?.data?.ref };
}
const hook = async (providerRef, id, amount) => { const raw = JSON.stringify({ event: 'charge.success', data: { id, reference: providerRef, amount, status: 'success' } }); return call('POST', '/webhooks/nip', null, raw, { 'x-paystack-signature': createHmac('sha512', secret).update(raw).digest('hex') }); };
const pref = (ref) => tinker(`echo App\\Models\\VirtualAccount::query()->where("letting_id", DB::table("lettings")->where("ref","${ref}")->value("id"))->orderByDesc("id")->value("provider_ref");`);
async function prep(L, who) {
  let r = await call('POST', `/lettings/${L.ref}/landlord-lock`, landlord, {}); console.log(L.ref, 'lock', r.s, r.j?.error?.message ?? '');
  r = await call('POST', `/lettings/${L.ref}/checkout`, who, {}); console.log(L.ref, 'checkout', r.s, r.j?.error?.message ?? '');
  return r.j?.data?.expected_minor;
}
const mode = process.argv[2];
const s = new Date(Date.now() + (7 + 365 * yr()) * 864e5), e = new Date(s.getTime() + 365 * 864e5);
if (mode === 'P') {
  const L = await mk('P', '08030000001', s, e); const exp = await prep(L, tenant);
  const r = await hook(pref(L.ref), 9300000 + Math.floor(Math.random() * 1e5), Math.floor(exp * 0.4)); console.log('part', r.s, JSON.stringify(r.j).slice(0, 200));
  console.log('REF_P', L.ref);
}
if (mode === 'BA') {
  const B = await mk('B', '08030000005', s, e); const expB = await prep(B, tenant2);
  let r = await hook(pref(B.ref), 9700000 + Math.floor(Math.random() * 1e5), Math.floor(expB * 0.4)); console.log('B part', r.s, r.j?.data?.reason);
  const A = await mk('A', '08030000001', s, e, B.id); const expA = await prep(A, tenant);
  if (expA) { r = await hook(pref(A.ref), 9800000 + Math.floor(Math.random() * 1e5), expA); console.log('A full', r.s, r.j?.data?.reason); }
  r = await hook(pref(B.ref), 9900000 + Math.floor(Math.random() * 1e5), expB - Math.floor(expB * 0.4)); console.log('B rest', r.s, JSON.stringify(r.j?.data));
  const t = await call('GET', `/lettings/${B.ref}`, tenant2); console.log('B transfer', JSON.stringify(t.j?.data?.transfer).slice(0, 400));
  console.log('REF_B', B.ref, 'REF_A', A.ref);
}
if (mode === 'AB') {
  const A = await mk('A', '08030000001', s, e); const B = await mk('B', '08030000005', s, e, A.id);
  const expB = await prep(B, tenant2); // B first to the lock + checkout
  const expA = await prep(A, tenant); // A: may be refused by the earlier overlap guard
  let r = await hook(pref(B.ref), 9400000 + Math.floor(Math.random() * 1e5), Math.floor(expB * 0.4)); console.log('B part', r.s, JSON.stringify(r.j).slice(0, 160));
  if (expA) { r = await hook(pref(A.ref), 9500000 + Math.floor(Math.random() * 1e5), expA); console.log('A full', r.s, JSON.stringify(r.j).slice(0, 160)); }
  r = await hook(pref(B.ref), 9600000 + Math.floor(Math.random() * 1e5), expB - Math.floor(expB * 0.4)); console.log('B rest', r.s, JSON.stringify(r.j).slice(0, 200));
  const t = await call('GET', `/lettings/${B.ref}`, tenant2); console.log('B transfer', JSON.stringify(t.j?.data?.transfer).slice(0, 300));
  console.log('REF_A', A.ref, 'REF_B', B.ref);
}
