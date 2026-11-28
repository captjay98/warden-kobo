import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const REF = process.argv[2];
const B = 'http://127.0.0.1:8210/app/', OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
async function sess(phone) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const p = await ctx.newPage(); await p.goto(B); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(2500);
  await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800);
  await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2000);
  const f = async (i, t) => { const e = p.locator('input:visible').nth(i); await e.focus(); await e.fill(''); await p.keyboard.type(t, { delay: 15 }); };
  await f(0, phone); await f(1, 'maigida-local-1'); await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(2500); return p;
}
const shot = async (p, h, n, w = 4000) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); await p.mouse.move(2, 2); await p.screenshot({ path: `${OUT}ui-${n}.png` }); };
{ const p = await sess('08030000001'); await shot(p, '#/holds', 'tenant-holds', 6000); await shot(p, `#/lettings/${REF}/checkout`, 'checkout-partial'); await shot(p, '#/lettings/MG-KD-757AA3/deed', 'deed', 6000); }
{ const p = await sess('08030000004'); await shot(p, '#/holds', 'landlord-holds', 6000); }
await browser.close();
