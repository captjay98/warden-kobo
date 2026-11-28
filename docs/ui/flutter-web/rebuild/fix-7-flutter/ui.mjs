// Fix 7 Flutter on-screen checks. Usage: node ui.mjs <chunk>. Real signed-in sessions in the built app, keyboard input.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { call, login } from './api.mjs';
const B = 'http://127.0.0.1:8210/app/', OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
async function sess(phone) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const p = await ctx.newPage();
  await p.goto(B); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(2500);
  await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800);
  await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2000);
  await kb(p, 0, phone); await kb(p, 1, 'maigida-local-1');
  await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(2500);
  return p;
}
async function kb(p, i, text) { const e = p.locator('input:visible, textarea:visible').nth(i); await e.click(); await p.waitForTimeout(500); await p.keyboard.press('Meta+A'); await p.keyboard.press('Backspace'); await p.keyboard.type(text, { delay: 25 }); }
const go = async (p, h, w = 3000) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); };
const shot = async (p, n, w = 1200) => { await p.mouse.move(2, 2); await p.waitForTimeout(w); await p.screenshot({ path: `${OUT}f7-${n}.png` }); console.log('shot', n); };
const text = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 900));
const T = async (name, f) => { try { await f(); } catch (e) { console.log('FAIL', name, String(e).split('\n')[0]); } };
const chunk = process.argv[2];

if (chunk === 'a') { // N2: Bala is agent for Ngozi and caretaker for Musa
  await T('n2', async () => {
    const p = await sess('08030000003'); await go(p, '#/lettings/new', 3500);
    await shot(p, 'n2-0-mixed-unpicked'); console.log(await text(p));
    await p.getByText('Landlord Musa', { exact: true }).first().click(); await p.waitForTimeout(1500); await shot(p, 'n2-1-musa-caretaker'); console.log(await text(p));
    await p.getByText('Landlord Ngozi', { exact: true }).first().click(); await p.waitForTimeout(1500); await shot(p, 'n2-2-ngozi-agent');
    await p.getByText('Landlord Musa', { exact: true }).first().click(); await p.waitForTimeout(1500);
    await kb(p, 0, '1200000'); await kb(p, 1, '08030000002'); await kb(p, 2, 'Kaduna'); await kb(p, 3, String(100 + Math.floor(Math.random() * 800)) + ' Fix7 Close'); await kb(p, 4, '08030000001');
    await p.mouse.move(200, 500); await p.mouse.wheel(0, 900); await p.waitForTimeout(1200); await shot(p, 'n2-3-filled');
    await p.mouse.click(195, 656); await p.waitForTimeout(1500);
    await p.mouse.click(342, 210); await p.waitForTimeout(1000);
    await p.keyboard.press('Meta+A'); await p.keyboard.type('14/10/2028', { delay: 30 }); await p.waitForTimeout(500);
    await p.keyboard.press('Enter'); await p.waitForTimeout(1500); await p.mouse.click(318, 515); await p.waitForTimeout(1500); await shot(p, 'dbg-after-ok');
    await p.mouse.click(195, 744); await p.waitForTimeout(4500); await shot(p, 'n2-4-sent'); console.log(await text(p));
  });
}
if (chunk === 'b') { // N1 flat detail (listing ids from argv: caretaker, agent)
  for (const [id, n] of [[process.argv[3], 'caretaker'], [process.argv[4], 'agent'], ['49', 'landlord']]) {
    const p = await sess('08030000001');
    await go(p, '#/explore/' + id, 4000); await p.mouse.wheel(0, 500); await p.waitForTimeout(800); await shot(p, 'n1-flat-' + n); console.log(n, (await text(p)).match(/Listed by[^|]*?Verified/)?.[0]);
  }
}
if (chunk === 'c') { // N6 settings sheets
  for (const [ph, n] of [['08030000003', 'bala-links'], ['08030000005', 'hauwa-invites']]) {
    const p = await sess(ph); await go(p, '#/settings', 3500);
    await p.getByText('Your letting agent').first().click(); await p.waitForTimeout(2500); await shot(p, 'n6-' + n); console.log(n, (await text(p)).match(/Listed by[^|]*?Verified/)?.[0]);
  }
}
if (chunk === 'd') { // N4 N5 N3
  const p = await sess('08030000005'); await go(p, '#/holds', 4500); await shot(p, 'n4n5-hauwa-holds'); console.log(await text(p));
  await go(p, '#/lettings/MG-KD-3EA74D/checkout', 4500); await shot(p, 'n3-refund'); console.log(await text(p));
  const q = await sess('08030000001'); await go(q, '#/holds', 4500); await shot(q, 'n4-amina-holds'); console.log(await text(q));
}
await browser.close();
