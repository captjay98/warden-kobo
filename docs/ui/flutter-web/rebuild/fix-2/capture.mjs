// Fix round 2 core, screens 03 13 17 18: capture mock (s03 s13 s17 s18) and the app build at /app/, 390x812, then a pair (mock | app).
// Usage: node capture-08-13.mjs [08 09 ...]. Output next to this file: mock-NN.png, app-NN.png, pair-NN.png. Never commit (13 shows real codes).
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app/`;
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


const all = ['03', '13', '17', '18'].filter(want);
await mocks(all);
if (want('03')) {
  const p = await open();
  await go(p, '#/auth/sign-up');
  const phone = '08035' + String(Math.floor(Math.random() * 1e6)).padStart(6, '0');
  await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, phone); await fill(p, 2, PW);
  await p.getByText(/Create account|Sign up|Continue/i).last().click().catch(() => {});
  await p.waitForTimeout(3000);
  await shot(p, '03');
}
if (want('13')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-FE6D94/codes'); await shot(p, '13'); }
if (want('17')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-C1D416/receipt'); await shot(p, '17'); }
if (want('18')) { const p = await signIn('08030000004'); await go(p, '#/holds'); await shot(p, '18'); }
await browser.close();
