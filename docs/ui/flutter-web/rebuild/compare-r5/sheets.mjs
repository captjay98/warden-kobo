import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const OUT = new URL('.', import.meta.url).pathname;
const b = await chromium.launch();
for (const [name, hash, label] of [['bank', '#/verify/bank', 'More banks'], ['states', '#/explore/post', 'More states']]) {
  const ctx = await b.newContext({ viewport: { width: 390, height: 812 }, reducedMotion: 'reduce' });
  const p = await ctx.newPage();
  await p.goto('http://127.0.0.1:8210/app/');
  await p.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
  await p.waitForTimeout(2500);
  await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await p.waitForTimeout(800);
  await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2200);
  const el = (i) => p.locator('input:visible, textarea:visible').nth(i);
  await el(0).focus(); await p.keyboard.type('08030000003', { delay: 15 });
  await el(1).focus(); await p.keyboard.type('maigida-local-1', { delay: 15 });
  await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(2500);
  await p.evaluate((h) => { location.hash = h; }, hash); await p.waitForTimeout(2500);
  await p.getByText(label, { exact: true }).first().click({ force: true }); await p.waitForTimeout(1800);
  await p.screenshot({ path: `${OUT}sheet-${name}.png` });
}
await b.close();
