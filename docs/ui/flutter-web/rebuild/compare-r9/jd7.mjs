import { sess, go, shot, kb, browser } from './ui9.mjs';
import { execFileSync } from 'node:child_process';
const REF = process.argv[2]; const AGENT = process.env.AGENT || '08030000002';
const API = 'http://127.0.0.1:8210/api/v1';
const login = async (phone) => (await (await fetch(API + '/auth/login', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ phone, password: 'maigida-local-1' }) })).json()).data.token;
const tt = await login('08030000001');
const rv = await (await fetch(`${API}/lettings/${REF}/codes/reveal`, { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + tt } })).json();
const code = JSON.stringify(rv).match(/"release_code":"?(\d{4})/)?.[1] ?? JSON.stringify(rv).match(/\b(\d{4})\b/)?.[1];
console.log('reveal keys', Object.keys(rv.data ?? {}).join(','), 'got code', !!code);
const state = () => execFileSync('php', ['artisan', 'tinker', '--execute', `echo DB::table("escrow_deals")->where("id", DB::table("lettings")->where("ref","${REF}")->value("deal_id"))->value("state");`], { cwd: '/Users/captjay98/projects/warden-kobo/mai-gida' }).toString().trim().split('\n').pop();
// tenant sees codes then they hide after 30 s
const tp = await sess('08030000001'); await go(tp, `#/lettings/${REF}/codes`, 6000); await shot(tp, 'jd6-codes-visible');
await tp.waitForTimeout(32000); await shot(tp, 'jd6-codes-after32s');
// agent keys code into the pane
const ap = await sess(AGENT); await go(ap, `#/lettings/${REF}/keypad`, 5000);
await ap.mouse.click(1300, 767); await ap.waitForTimeout(500);
const pos = { 1: [1276, 842], 2: [1349, 842], 3: [1423, 842], 4: [1276, 872], 5: [1349, 872], 6: [1423, 872], 7: [1276, 902], 8: [1349, 902], 9: [1423, 902] };
for (const d of code) { await ap.getByText(d, { exact: true }).last().click({ timeout: 6000 }); await ap.waitForTimeout(400); }
await shot(ap, 'jd7-keyed');
await ap.getByText('Release code').first().click().catch(() => {}); await ap.waitForTimeout(4000);
await shot(ap, 'jd7-result'); console.log('deal', state());
await browser.close();
