// Round 6 click-through journey in the app UI. Only the bank transfer (a webhook) is sent by script; everything else is a tap or a key press.
import { createHmac } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { sess, kb, go, shot, browser } from './ui6.mjs';
const MG = '/Users/captjay98/projects/warden-kobo/mai-gida';
const API = 'http://127.0.0.1:8210/api/v1';
const tinker = (c) => execFileSync('php', ['artisan', 'tinker', '--execute', c], { cwd: MG }).toString().trim().split('\n').pop();
const secret = tinker('echo config("mai-gida.payments.webhook_secret");');
const log = (s, ok, note = '') => console.log(`STEP ${s}: ${ok ? 'OK' : 'BROKE'} ${note}`);
const tap = async (p, text, w = 2500) => { await p.getByText(text).last().click({ timeout: 8000 }); await p.waitForTimeout(w); };
const step = async (name, f) => { try { const r = await f(); log(name, true, r ?? ''); return true; } catch (e) { log(name, false, String(e).split('\n')[0]); return false; } };
const hook = async (providerRef, id, amount) => { const raw = JSON.stringify({ event: 'charge.success', data: { id, reference: providerRef, amount, status: 'success' } }); const r = await fetch(API + '/webhooks/nip', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'x-paystack-signature': createHmac('sha512', secret).update(raw).digest('hex') }, body: raw }); return (await r.json()).data?.reason ?? 'credited'; };
const stateOf = (ref) => tinker(`echo DB::table("escrow_deals")->where("id", DB::table("lettings")->where("ref","${ref}")->value("deal_id"))->value("state");`);
let ref = process.argv[2] === 'draft' ? null : process.argv[2];
const lastRef = () => tinker('echo DB::table("lettings")->orderByDesc("id")->value("ref");');

await step('0a landlord Ngozi invites caretaker (Settings, Caretaker tab, phone, Invite)', async () => {
  const p = await sess('08030000093'); await go(p, '#/settings', 3000);
  await p.getByText('Your letting agent').first().click(); await p.waitForTimeout(2000);
  await p.getByText('Caretaker', { exact: true }).first().click(); await p.waitForTimeout(1000);
  await kb(p, 0, '08030000002'); await tap(p, 'Invite my caretaker', 3000); await shot(p, 'm-cj0a-invited');
});
await step('0 caretaker accepts the landlord invite in Settings', async () => {
  const q = await sess('08030000002'); await go(q, '#/settings', 3500);
  await q.getByText('Your letting agent').first().click(); await q.waitForTimeout(2500);
  await tap(q, 'Accept', 3000); await shot(q, 'm-cj0-accepted');
});
if (!ref) {
  const before = lastRef();
  await step('1 agent drafts a letting (type fields, pick date, Send to landlord)', async () => {
    const p = await sess('08030000002'); await go(p, '#/lettings/new', 3500);
    await kb(p, 0, '1200000'); await kb(p, 1, '08030000093'); await kb(p, 2, 'Kaduna'); await kb(p, 3, String(100 + Math.floor(Math.random() * 800)) + ' Journey Close'); await kb(p, 4, '08030000001');
    await p.mouse.move(200, 500); await p.mouse.wheel(0, 700); await p.waitForTimeout(1200);
    await p.mouse.click(195, 656); await p.waitForTimeout(1500);
    await p.mouse.click(342, 210); await p.waitForTimeout(1000); await shot(p, 'm-cj1-date-typing');
    const yr = 2028;
    await p.keyboard.press('Meta+A'); await p.keyboard.type(process.env.JDATE || '01/02/2027', { delay: 30 }); await p.waitForTimeout(500); await shot(p, 'm-cj1-date-typed');
    await tap(p, 'OK', 1500); await shot(p, 'm-cj1-date-chosen');
    await tap(p, 'Send to landlord to lock', 4000); await shot(p, 'm-cj1-sent');
  });
  ref = lastRef(); if (ref === before) { console.log('no new letting'); await browser.close(); process.exit(0); }
  console.log('REF', ref);
}
await step('2 landlord opens Lock screen and taps Lock account & approve', async () => {
  const p = await sess('08030000093'); await go(p, `#/lettings/${ref}/lock`, 3500); await shot(p, 'm-cj2-lock');
  await tap(p, 'Lock account & approve', 4000); await shot(p, 'm-cj2-locked'); return 'state ' + stateOf(ref);
});
let tp;
await step('3a tenant opens the deed and taps Continue to bank transfer', async () => {
  tp = await sess('08030000001'); await go(tp, `#/lettings/${ref}/deed`, 3500); await shot(tp, 'm-cj3-deed');
  await tap(tp, 'Continue to bank transfer', 4000); await shot(tp, 'm-cj3-checkout');
});
const providerRef = tinker(`echo App\\Models\\VirtualAccount::query()->where("letting_id", DB::table("lettings")->where("ref","${ref}")->value("id"))->orderByDesc("id")->value("provider_ref");`);
await step('3b part payment 40% arrives; tenant reopens screen (STILL TO SEND)', async () => {
  const r = await hook(providerRef, 9000000 + Math.floor(Math.random() * 1e6), 52800000);
  await go(tp, `#/lettings/${ref}/checkout`, 4000); await shot(tp, 'm-cj3-partial'); return r;
});
await step('3c tenant taps I have sent', async () => { await tap(tp, /I have sent/, 3000); await shot(tp, 'm-cj3-sent-tap'); });
await step('3d rest arrives; tenant sees funded', async () => {
  const r = await hook(providerRef, 9000000 + Math.floor(Math.random() * 1e6), 79200000);
  await go(tp, '#/holds', 4000); await shot(tp, 'm-cj3-funded-holds'); return r + ' deal ' + stateOf(ref);
});
await step('4 landlord opens Keys Ready and taps Mark keys ready for inspection', async () => {
  const p = await sess('08030000093'); await go(p, `#/lettings/${ref}/keys-ready`, 3500); await shot(p, 'm-cj4-keys');
  await tap(p, 'Mark keys ready for inspection', 4000); await shot(p, 'm-cj4-marked'); return 'deal ' + stateOf(ref);
});
let ap;
await step('5 agent opens keypad and taps The keys are at the flat', async () => {
  ap = await sess('08030000002'); await go(ap, `#/lettings/${ref}/keypad`, 3500); await shot(ap, 'm-cj5-keypad');
  await tap(ap, 'The keys are at the flat', 4000); await shot(ap, 'm-cj5-arrived'); return 'deal ' + stateOf(ref);
});
await step('6-pre codes request blocked: retry sentence and button', async () => {
  const b = await sess('08030000001', { block: /\/codes\/reveal/ }); await go(b, `#/lettings/${ref}/codes`, 4500); await shot(b, 'm-cj6-blocked');
  const t = await b.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 600)); console.log('BLOCKED TEXT', t);
  await tap(b, 'Try again', 3000); await shot(b, 'm-cj6-blocked-retry');
});
let code = null;
await step('6a tenant opens Test the keys and sees the window card', async () => {
  await go(tp, `#/lettings/${ref}/codes`, 4000); await shot(tp, 'm-cj6-codes');
  const t = await tp.evaluate(() => document.body.innerText + ' ' + [...document.querySelectorAll('[aria-label]')].map((e) => e.getAttribute('aria-label')).join(' '));
  const m = t.match(/Release[^0-9]{0,40}(\d{4})/); code = m ? m[1] : null; return 'code read from screen: ' + (code ? 'yes' : 'no');
});
await step('6b tenant taps Extend by 48 hours once', async () => { await tap(tp, 'Extend by 48 hours', 3500); await shot(tp, 'm-cj6-extended'); });
await step('7 agent keys in the release code and taps Release code', async () => {
  if (!code) throw new Error('release code not readable from the screen text');
  await go(ap, `#/lettings/${ref}/keypad`, 3500);
  await tap(ap, 'Release code', 800);
  for (const d of code) { await ap.getByText(d, { exact: true }).last().click({ timeout: 6000 }); await ap.waitForTimeout(400); }
  await ap.waitForTimeout(3500); await shot(ap, 'm-cj7-result'); return 'deal ' + stateOf(ref);
});
await browser.close();
