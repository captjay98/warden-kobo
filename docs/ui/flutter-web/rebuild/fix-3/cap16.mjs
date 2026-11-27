// Compare round 2: 20 mock phones vs the app build at /app/ (390x812, DPR 1, reduced motion, fonts ready, pointer parked).
// Usage: node capture.mjs [01 02 ...]. Output next to this file: mock-NN.png, app-NN.png, sbs-NN.png (mock | app | diff), diff.json.
// Never commit the pngs (13 and 14 show real codes).
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync, writeFileSync, existsSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app/`;
const OUT = new URL('.', import.meta.url).pathname;
const MOCK_HTML = readFileSync('/Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida.html', 'utf8');
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);
const ALL = Array.from({ length: 20 }, (_, i) => String(i + 1).padStart(2, '0'));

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
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  await page.screenshot({ path: `${OUT}app-${name}.png` });
}
async function signIn(phone) {
  const page = await open();
  await go(page, '#/auth/sign-in');
  await fill(page, 0, phone); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(2500);
  return page;
}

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
      document.querySelectorAll('.screen-tag, .filter-pills, .single-nav').forEach((t) => { t.style.display = 'none'; });
      const p = document.querySelector(`[data-screen="${s}"] .phone`);
      p.style.boxShadow = 'none'; p.style.borderRadius = '0'; p.style.border = '0';
    }, `s${n}`);
    await page.evaluate(() => document.fonts.ready);
    await page.mouse.move(2, 2);
    await page.waitForTimeout(500);
    await page.locator(`[data-screen="s${n}"] .phone`).screenshot({ path: `${OUT}mock-${n}.png` });
  }
  await ctx.close();
}



if (want('15')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-FC-BBFAE8/dispute'); await p.getByText('Add photo').first().click().catch(() => {}); await p.waitForTimeout(1500); await shot(p, '15'); }
if (want("16")) { const p = await signIn("08030000005"); await go(p, "#/lettings/MG-KD-00D063/resolve"); await p.waitForTimeout(2500);
  const el = p.locator("input:not([disabled])").first(); await el.click({force:true}); await el.fill("1200000"); await p.waitForTimeout(500);  await p.waitForTimeout(1000); await shot(p, "16"); }
if (want('x1')) { const p = await signIn('08030000002'); await go(p, '#/holds'); await shot(p, 'x1-holds'); await go(p, '#/inbox'); await shot(p, 'x1-inbox'); }

// side by side: mock | app | diff (red = channel delta over 24/255), and the share of pixels over threshold
const ctx = await browser.newContext({ viewport: { width: 1200, height: 830 } });
const page = await ctx.newPage();
const dj = existsSync(`${OUT}diff.json`) ? JSON.parse(readFileSync(`${OUT}diff.json`, 'utf8')) : {};
for (const n of ALL.filter(want)) {
  if (!existsSync(`${OUT}app-${n}.png`)) continue;
  const a = readFileSync(`${OUT}mock-${n}.png`).toString('base64');
  const b = readFileSync(`${OUT}app-${n}.png`).toString('base64');
  await page.setContent('<body style="margin:0;background:#888"><canvas id=c width=1200 height=812></canvas></body>');
  const share = await page.evaluate(async ([a, b]) => {
    const load = (s) => new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
    const [ia, ib] = await Promise.all([load(a), load(b)]);
    const c = document.getElementById('c'); const x = c.getContext('2d');
    x.drawImage(ia, 0, 0); x.drawImage(ib, 405, 0);
    const px = (img) => { const t = document.createElement('canvas'); t.width = 390; t.height = 812; const g = t.getContext('2d'); g.drawImage(img, 0, 0); return g.getImageData(0, 0, 390, 812); };
    const da = px(ia); const db = px(ib);
    const out = x.createImageData(390, 812); let n = 0;
    for (let i = 0; i < da.data.length; i += 4) {
      const d = Math.max(Math.abs(da.data[i] - db.data[i]), Math.abs(da.data[i + 1] - db.data[i + 1]), Math.abs(da.data[i + 2] - db.data[i + 2]));
      if (d > 24) { n++; out.data[i] = 255; out.data[i + 1] = 0; out.data[i + 2] = 0; out.data[i + 3] = 255; }
      else { const g = (da.data[i] + da.data[i + 1] + da.data[i + 2]) / 3; out.data[i] = out.data[i + 1] = out.data[i + 2] = 255 - (255 - g) * 0.25; out.data[i + 3] = 255; }
    }
    x.putImageData(out, 810, 0);
    return (100 * n / (390 * 812));
  }, [a, b]);
  dj[n] = Math.round(share * 10) / 10;
  await page.screenshot({ path: `${OUT}sbs-${n}.png`, clip: { x: 0, y: 0, width: 1200, height: 812 } });
}
writeFileSync(`${OUT}diff.json`, JSON.stringify(dj, null, 1));
await browser.close();
