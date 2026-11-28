// Compare round 2: 20 mock phones vs the app build at /app/ (390x812, DPR 1, reduced motion, fonts ready, pointer parked).
// Usage: node capture.mjs [01 02 ...]. Output next to this file: mock-NN.png, app-NN.png, sbs-NN.png (mock | app | diff), diff.json.
// Never commit the pngs (13 and 14 show real codes).
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { readFileSync, writeFileSync, existsSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app/`;
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/compare-r6/';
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

await mocks(ALL.filter(want));

if (want('01')) { const p = await open(); await go(p, '#/auth/sign-up'); await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, '0803 442 1908'); await fill(p, 2, PW); await shot(p, '01'); }
if (want('02')) { const p = await open(); await go(p, '#/auth/sign-in'); await fill(p, 0, '0803 442 1908'); await fill(p, 1, PW); await shot(p, '02'); }
if (want('03')) {
  const p = await open(); await go(p, '#/auth/sign-up');
  const phone = '08035' + String(Math.floor(Math.random() * 1e6)).padStart(6, '0');
  await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, phone); await fill(p, 2, PW);
  await p.getByText(/Create account|Sign up|Continue/i).last().click().catch(() => {});
  await p.waitForTimeout(3000); await shot(p, '03');
}
if (want('04')) { const p = await signIn('08030000002'); await go(p, '#/verify/bank'); await fill(p, 0, '0041928821'); await p.waitForTimeout(2000); await shot(p, '04'); }
if (want('05')) { const p = await signIn('08030000002'); await go(p, '#/verify/property'); await fill(p, 0, '4501-8829-310'); await p.waitForTimeout(2000); await shot(p, '05'); }
if (want('06')) {
  const p = await signIn('08030000003'); await go(p, '#/check');
  await fill(p, 0, '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k.');
  await p.getByText('Check').last().click().catch(() => {});
  await p.waitForTimeout(2500); await shot(p, '06');
}
if (want('07')) { const p = await signIn('08030000003'); await go(p, '#/lettings/new'); await fill(p, 0, '1200000'); await p.waitForTimeout(800); await shot(p, '07'); }
if (want('08')) {
  const p = await signIn('08030000003'); await go(p, '#/check');
  await fill(p, 0, '2 bedroom flat at Barnawa GRA, Kaduna. Rent ₦1,200,000 per year, agency fee 10%, legal fee 10%, caution ₦50,000.');
  await p.getByText('Turn into safe MaiGida hold').last().click();
  await p.waitForTimeout(3500); await shot(p, '08');
}
if (want('09')) { const p = await signIn('08030000002'); await go(p, '#/lettings/MG-KD-1EF81A/lock'); await shot(p, '09'); }
if (want('10')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-757AA3/deed'); await p.waitForTimeout(3000); await shot(p, '10'); }
if (want('11')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-757AA3/checkout'); await shot(p, '11'); }
if (want('12')) { const p = await signIn('08030000002'); await go(p, '#/lettings/MG-KD-8E9AC4/keys-ready'); await shot(p, '12'); }
if (want('13')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-FE6D94/codes'); await shot(p, '13'); }
if (want('14')) { const p = await signIn('08030000003'); await go(p, '#/lettings/MG-KD-FE6D94/keypad'); await shot(p, '14'); }
if (want('15')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-FC-BBFAE8/dispute'); await shot(p, '15'); }
if (want('16')) { const p = await signIn('08030000005'); await go(p, '#/lettings/MG-KD-00D063/resolve'); await shot(p, '16'); }
if (want('17')) { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-C1D416/receipt'); await shot(p, '17'); }
if (want('18')) { const p = await signIn('08030000004'); await go(p, '#/holds'); await shot(p, '18'); }
if (want('19')) { const p = await signIn('08030000004'); await go(p, '#/inbox'); await shot(p, '19'); }
if (want('20')) { const p = await signIn('08030000004'); await go(p, '#/settings'); await shot(p, '20'); }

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
