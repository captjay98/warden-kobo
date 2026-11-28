import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 390, height: 812 }, reducedMotion: 'reduce' });
const p = await ctx.newPage();
await p.goto('http://127.0.0.1:8210/app/');
await p.waitForSelector('flt-glass-pane', { state: 'attached' });
await p.waitForTimeout(2500);
await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2000);
const f = async (i, t) => { const e = p.locator('input:visible, textarea:visible').nth(i); await e.focus(); await e.fill(''); await p.keyboard.type(t, { delay: 15 }); };
await f(0, '08035555503'); await f(1, 'maigida-local-1');
await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(3000);
for (const [n,h] of [['u18','#/holds'],['u20','#/settings'],['u19','#/inbox']]) {
  await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(2500);
  await p.mouse.move(2,2); await p.screenshot({ path: `app-${n}.png` });
}
await b.close();
