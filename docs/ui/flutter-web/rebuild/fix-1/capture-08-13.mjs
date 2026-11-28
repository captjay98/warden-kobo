// Fix round 1, screens 08-13: capture mock (s08..s13) and the app build at /app-j/, 390x812, then a pair (mock | app).
// Usage: node capture-08-13.mjs [08 09 ...]. Output next to this file: mock-NN.png, app-NN.png, pair-NN.png. Never commit (13 shows real codes).
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app-j/`;
const OUT = new URL('.', import.meta.url).pathname;
const MOCK_HTML = readFileSync('/Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida.html', 'utf8');
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);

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
  const el = page.locator('input, textarea').nth(i);
  await el.focus();
  await el.fill('');
  await page.keyboard.type(text, { delay: 15 });
}
async function go(page, hash) {
  await page.evaluate((h) => { location.hash = h; }, hash);
  await page.waitForTimeout(2000);
}
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.waitForTimeout(900);
  await page.screenshot({ path: `${OUT}app-${name}.png` });
}
async function signIn(phone) {
  const page = await open();
  await go(page, '#/auth/sign-in');
  await fill(page, 0, phone);
  await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(2500);
  return page;
}

// The mock phones, one by one, with the device frame and shadow removed so only the 390x812 screen is compared.
async function mocks(names) {
  const ctx = await browser.newContext({ viewport: { width: 700, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.route('**/mock-j.html', (r) => r.fulfill({ contentType: 'text/html', body: MOCK_HTML }));
  await page.goto(`${ORIGIN}/mock-j.html`, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  for (const n of names) {
    await page.evaluate((s) => {
      document.querySelectorAll('.screen-wrap').forEach((w) => { w.style.display = w.dataset.screen === s ? 'grid' : 'none'; });
      document.querySelectorAll('header, nav, .snav, .workbench, [class*="bar"]').forEach((t) => { if (!t.closest('.phone')) t.style.display = 'none'; });
      document.querySelectorAll('.screen-tag').forEach((t) => { t.style.display = 'none'; });
      const p = document.querySelector(`[data-screen="${s}"] .phone`);
      p.style.boxShadow = 'none'; p.style.borderRadius = '0'; p.style.border = '0';
    }, `s${n}`);
    await page.waitForTimeout(500);
    await page.locator(`[data-screen="s${n}"] .phone`).screenshot({ path: `${OUT}mock-${n}.png` });
  }
  await ctx.close();
}

const all = ['08', '09', '10', '11', '12', '13'].filter(want);
await mocks(all);

if (want('08')) {
  const p = await signIn('08030000003');
  await go(p, '#/check');
  await fill(p, 0, '2 bedroom flat at Barnawa GRA, Kaduna. Rent ₦1,200,000 per year, agency fee 10%, legal fee 10%, caution ₦50,000.');
  await p.getByText('Turn into safe MaiGida hold').last().click();
  await p.waitForTimeout(3500);
  await shot(p, '08');
}
// 09: the landlord, deed not yet locked.
if (want('09')) { const p = await signIn('08030000002'); await go(p, '#/lettings/MG-KD-1EF81A/lock'); await shot(p, '09'); }
// 10: the tenant; MG-KD-757AA3 is already locked by the landlord (payout line and Verified), MG-KD-1EF81A is not (before).
if (want('10')) {
  const p = await signIn('08030000001');
  await go(p, '#/lettings/MG-KD-757AA3/deed'); await shot(p, '10');
  await go(p, '#/lettings/MG-KD-1EF81A/deed'); await shot(p, '10-before');
}
if (want('11')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-757AA3/checkout'); await shot(p, '11'); }
if (want('12')) { const p = await signIn('08030000002'); await go(p, '#/lettings/MG-KD-8E9AC4/keys-ready'); await shot(p, '12'); }
if (want('13')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-FE6D94/codes'); await shot(p, '13'); }

// pairs: mock | app
const ctx = await browser.newContext({ viewport: { width: 800, height: 840 } });
const page = await ctx.newPage();
for (const n of all) {
  const a = readFileSync(`${OUT}mock-${n}.png`).toString('base64');
  const b = readFileSync(`${OUT}app-${n}.png`).toString('base64');
  await page.setContent(`<body style="margin:0;background:#888;display:flex;gap:10px;padding:10px"><img src="data:image/png;base64,${a}"><img src="data:image/png;base64,${b}"></body>`);
  await page.waitForTimeout(200);
  await page.screenshot({ path: `${OUT}pair-${n}.png`, clip: { x: 0, y: 0, width: 800, height: 832 } });
}
await browser.close();
