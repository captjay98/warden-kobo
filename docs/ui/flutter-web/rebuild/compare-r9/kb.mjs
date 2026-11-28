// Keyboard, history, session, selection, overflow, leak capture. Signed in as Bala (08030000003) at 1440 light. Writes net.jsonl (responses) and prints findings.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { writeFileSync, appendFileSync } from 'node:fs';
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/compare-r9/';
const NET = '/Users/captjay98/projects/warden-kobo/.tmp/r8-net.jsonl';
writeFileSync(NET, '');
const BASE = 'http://127.0.0.1:8210/app/';
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce', colorScheme: 'light' });
const page = await ctx.newPage();
const cons = [];
page.on('console', (m) => { if (['error', 'warning'].includes(m.type())) cons.push(m.type() + ': ' + m.text().slice(0, 160)); });
page.on('pageerror', (e) => cons.push('pageerror ' + String(e).slice(0, 160)));
page.on('response', async (r) => { try { if (r.url().includes('/api/')) appendFileSync(NET, JSON.stringify({ u: r.url(), s: r.status(), b: (await r.text()).slice(0, 20000) }) + '\n'); } catch {} });
const hash = () => page.evaluate(() => location.hash);
const go = async (h, w = 2500) => { await page.evaluate((x) => { location.hash = x; }, h); await page.waitForTimeout(w); };
const shot = async (n) => { await page.mouse.move(2, 2); await page.waitForTimeout(900); await page.screenshot({ path: `${OUT}d/${n}.png` }); };
const focused = () => page.evaluate(() => { const a = document.activeElement; if (!a) return 'none'; return `${a.tagName}|${a.getAttribute('role') || ''}|${(a.getAttribute('aria-label') || a.innerText || a.value || '').slice(0, 40)}`; });
await page.goto(BASE);
await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
await page.waitForTimeout(2500);
await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
await page.waitForTimeout(800);
await go('#/auth/sign-in');
const f = async (i, t) => { const e = page.locator('input:visible').nth(i); await e.click(); await page.waitForTimeout(300); await page.keyboard.type(t, { delay: 30 }); };
await f(0, '08030000003'); await f(1, PW);
await page.getByText('Sign in to MaiGida').first().click();
await page.waitForTimeout(4000);
console.log('after sign-in', await hash());
// 1 Tab order on Today
await go('#/today', 3500);
const tabs = [];
await page.mouse.click(700, 500); await page.waitForTimeout(300);
for (let i = 0; i < 22; i++) { await page.keyboard.press('Tab'); await page.waitForTimeout(250); tabs.push(await focused()); }
console.log('TAB today:\n' + tabs.map((t, i) => `${i + 1} ${t}`).join('\n'));
await shot('kb-focus-today');
// 2 command bar
await page.keyboard.press('Escape'); await page.mouse.click(700, 500);
await page.keyboard.press('/'); await page.waitForTimeout(900); await shot('kb-cmd-slash');
const cmdOpen1 = await page.getByText('Screens').count().catch(() => 0);
await page.keyboard.type('barnawa', { delay: 60 }); await page.waitForTimeout(1500); await shot('kb-cmd-typed');
await page.keyboard.press('Escape'); await page.waitForTimeout(500);
await page.keyboard.press('Control+k'); await page.waitForTimeout(900); await shot('kb-cmd-ctrlk');
await page.keyboard.press('Escape'); await page.waitForTimeout(500);
console.log('cmd screens text count after / :', cmdOpen1);
// 3 history
const seq = ['#/post-flat?step=1', '#/post-flat?step=2', '#/explore', '#/lettings', '#/lettings/MG-KD-7A7B95'];
const trail = [];
for (const h of seq) { await go(h, 2200); trail.push(await hash()); }
console.log('FORWARD trail', trail.join(' > '));
const back = [];
for (let i = 0; i < 4; i++) { await page.goBack(); await page.waitForTimeout(1800); back.push(await hash()); }
console.log('BACK trail', back.join(' > '));
await shot('kb-back-4');
await page.goForward(); await page.waitForTimeout(1800); console.log('FWD1', await hash());
// 4 explore filters in URL
await go('#/explore?state=Kaduna&beds=2', 3500); console.log('explore url', await hash()); await shot('kb-explore-filters');
// 5 reload keeps session and letting
await go('#/lettings/MG-KD-7A7B95', 3000);
await page.reload(); await page.waitForSelector('flt-glass-pane', { state: 'attached' }); await page.waitForTimeout(6000);
console.log('after reload hash', await hash(), 'signin shown', await page.getByText('Sign in to MaiGida').count());
await shot('kb-reload-letting');
// 6 text selection
await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
await page.mouse.dblclick(500, 223); await page.waitForTimeout(500);
console.log('selection after dblclick title:', JSON.stringify(await page.evaluate(() => String(window.getSelection()))));
await page.mouse.click(700, 460, { clickCount: 3 }); await page.waitForTimeout(500);
console.log('selection after tripleclick body:', JSON.stringify(await page.evaluate(() => String(window.getSelection()).slice(0, 80))));
await shot('kb-selection');
// 7 sweep: DOM text for codes / tokens
const dom = await page.evaluate(() => document.body.innerText + ' ' + [...document.querySelectorAll('[aria-label]')].map((e) => e.getAttribute('aria-label')).join(' '));
console.log('DOM length', dom.length, 'has 4-digit-code-like', /\b\d{4}\b/.test(dom), 'token-like', /[A-Za-z0-9]{32,}/.test(dom), 'invite', /invite[^ ]*\/[A-Za-z0-9]{8,}/i.test(dom));
// 8 overflow at widths
for (const w of [1440, 1024, 768]) {
  await page.setViewportSize({ width: w, height: 900 }); await page.waitForTimeout(1500);
  for (const h of ['#/today', '#/lettings', '#/explore', '#/inbox', '#/settings']) { await go(h, 1800); const sw = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]); if (sw[0] > sw[1]) console.log('OVERFLOW', w, h, sw.join('/')); }
}
console.log('overflow loop done');
console.log('CONSOLE', cons.length); cons.slice(0, 20).forEach((c) => console.log(c));
await browser.close();
