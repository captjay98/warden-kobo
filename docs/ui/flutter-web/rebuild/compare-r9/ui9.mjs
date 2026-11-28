// Round 6 on-screen checks. Usage: node ui6.mjs <chunk> [args]. Real signed-in sessions, keyboard input (select-all then type).
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const B = 'http://127.0.0.1:8210/app/', OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
export async function sess(phone, { block } = {}) {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const p = await ctx.newPage();
  if (block) await p.route(block, (r) => r.abort());
  await p.goto(B); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(2500);
  await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800);
  await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2000);
  await kb(p, 0, phone); await kb(p, 1, 'maigida-local-1');
  await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(2500);
  return p;
}
export async function kb(p, i, text) { // select-all then type, like a person
  const e = p.locator('input:visible, textarea:visible').nth(i);
  await e.click(); await p.waitForTimeout(500); await p.keyboard.press('Meta+A'); await p.keyboard.press('Backspace'); await p.keyboard.type(text, { delay: 25 });
}
export const go = async (p, h, w = 3000) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); };
export const shot = async (p, n, w = 1200) => { await p.mouse.move(2, 2); await p.waitForTimeout(w); await p.screenshot({ path: `${OUT}j-${n}.png` }); console.log('shot', n); };
export const inputs = (p) => p.locator('input:visible, textarea:visible').count();
export { browser };
