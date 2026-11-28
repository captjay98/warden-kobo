// Fix 7 Flutter capture helpers: API calls with real sessions. Passwords and tokens stay in the process.
export const API = 'http://127.0.0.1:8210/api/v1';
export const PW = 'maigida-local-1';
export async function call(method, path, token, body) {
  const r = await fetch(API + path, { method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) }, body: body === undefined ? undefined : JSON.stringify(body) });
  let j = null; try { j = await r.json(); } catch { /* none */ }
  return { s: r.status, j };
}
export const login = async (p) => (await call('POST', '/auth/login', null, { phone: p, password: PW })).j?.data?.token;
