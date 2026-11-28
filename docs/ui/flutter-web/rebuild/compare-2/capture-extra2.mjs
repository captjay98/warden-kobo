// Extra states: 19 with unread items (tenant 08030000001), 20 and 18 for the tenant, for the unread dot/pill/tab-dot check.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
const BASE = 'http://127.0.0.1:8210/app/';
const OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
async function open() {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto(BASE);
  await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
  await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(800);
  return page;
}
async function fill(page, i, text) {
  const el = page.locator('input:visible, textarea:visible').nth(i);
  await el.focus(); await el.fill('');
  await page.keyboard.type(text, { delay: 15 });
}
async function go(page, hash) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(2200); }
const page = await open();
await go(page, '#/auth/sign-in');
await fill(page, 0, '08030000001'); await fill(page, 1, 'maigida-local-1');
await page.getByText('Sign in to MaiGida').first().click();
await page.waitForTimeout(2500);
for (const [name, hash] of [['19u', '#/inbox'], ['20t', '#/settings'], ['18t', '#/holds']]) {
  await go(page, hash);
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  await page.screenshot({ path: `${OUT}app-${name}.png` });
}
await browser.close();
