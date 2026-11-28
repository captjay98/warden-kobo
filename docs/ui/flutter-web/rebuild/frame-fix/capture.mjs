// Usage: node capture.mjs <before|after> <width>. Serves from frame-server (:8213) with the API proxied to :8212.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const [, , build, width] = process.argv;
const W = Number(width), B = `http://127.0.0.1:8213/${build}/`, OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: W, height: 844 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
const p = await ctx.newPage();
const kb = async (i, text) => { const e = p.locator('input:visible, textarea:visible').nth(i); await e.click(); await p.waitForTimeout(400); await p.keyboard.press('Meta+A'); await p.keyboard.press('Backspace'); await p.keyboard.type(text, { delay: 20 }); };
const shot = async (n) => { await p.mouse.move(1, 1); await p.waitForTimeout(900); await p.screenshot({ path: `${OUT}${build}-${W}-${n}.png` }); console.log('shot', n); };
const go = async (h, w = 2500) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); };
await p.goto(B); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(3000);
await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800);
await go('#/auth/sign-in', 2500);
await shot('01-signin');
await kb(0, '08030000098'); await kb(1, 'LiveTest1234');
await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(3500);
for (const [n, h] of [['02-explore', '#/explore'], ['03-holds', '#/holds'], ['04-inbox', '#/inbox'], ['05-bank', '#/verify/bank'], ['06-proof-meter', '#/verify/property'], ['07-check', '#/check'], ['08-post', '#/explore/post'], ['09-settings', '#/settings']]) {
  await go(h, 3000); await shot(n);
}
await browser.close();
