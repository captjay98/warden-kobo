// Browse pairs: the 9 phones of docs/ui/mocks/mai-gida-browse.html vs the app build at /app-browse/ (390x812, DPR 1).
// Usage: node capture.mjs [e1 e2 ...]. Writes mock-XX.png, app-XX.png and pair-XX.png beside this file. Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { writeFileSync, readFileSync, existsSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app-browse/`;
const OUT = new URL('.', import.meta.url).pathname;
const MOCK = 'file:///Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida-browse.html';
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);
const ALL = ['e1', 'e2', 'e3', 'd1', 'd2', 'd3', 'p1', 'p2', 'p3'];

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
  await page.keyboard.type(text, { delay: 10 });
}
async function go(page, hash, wait = 2500) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(wait); }
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1000);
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
const click = async (page, text, n = 0) => { await page.getByText(text, { exact: true }).nth(n).click({ force: true, timeout: 8000 }); await page.waitForTimeout(1500); };

// mocks
{
  const ctx = await browser.newContext({ viewport: { width: 700, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto(MOCK, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  for (const n of ALL.filter(want)) {
    const p = page.locator(`[data-screen="${n}"] .phone`);
    await p.evaluate((el) => { el.style.boxShadow = 'none'; el.style.borderRadius = '0'; el.style.border = '0'; });
    await p.screenshot({ path: `${OUT}mock-${n}.png` });
  }
  await ctx.close();
}

if (want('e1')) { const p = await signIn('08030000003'); await go(p, '#/explore'); await click(p, 'Kaduna'); await shot(p, 'e1'); }
if (want('e2')) { const p = await signIn('08030000003'); await go(p, '#/explore'); await click(p, 'Kaduna'); await click(p, 'Filters'); await shot(p, 'e2'); }
if (want('e3')) {
  const p = await signIn('08030000003'); await go(p, '#/explore'); await click(p, 'Lagos'); await click(p, 'Filters');
  await click(p, 'Verified only', 0);
  await p.getByText(/^Show/).first().click({ force: true }); await p.waitForTimeout(2000); await shot(p, 'e3');
}
const DIRECT = process.env.DIRECT_ID || '23';
const EXTERNAL = process.env.EXTERNAL_ID || '3';
if (want('d1')) { const p = await signIn('08030000003'); await go(p, `#/explore/${DIRECT}`, 3500); await shot(p, 'd1'); }
if (want('d2')) { const p = await signIn('08030000003'); await go(p, `#/explore/${DIRECT}`, 3500); await p.getByText('One-tap lock this flat').first().click(); await p.waitForTimeout(3500); await shot(p, 'd2'); }
if (want('d3')) { const p = await signIn('08030000003'); await go(p, `#/explore/${EXTERNAL}`, 3500); await shot(p, 'd3'); }
if (want('p1')) { const p = await signIn('08030000003'); await go(p, '#/explore/post'); await shot(p, 'p1'); }

async function fillPost(p) {
  await fill(p, 0, '2-bed flat, Barnawa GRA'); await fill(p, 1, 'Kaduna'); await fill(p, 2, 'Barnawa GRA'); await fill(p, 3, '12 Kachia Road');
  await fill(p, 4, 'Flat 2B'); await fill(p, 5, '2'); await fill(p, 6, '1200000'); await fill(p, 7, '120000'); await fill(p, 8, '60000'); await fill(p, 9, '50000');
}
if (want('p2') || want('p3')) {
  const mk = (c) => { const b = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64'); return { name: `photo-${c}.png`, mimeType: 'image/png', buffer: b }; };
  for (const n of ['p2', 'p3']) {
    if (!want(n)) continue;
    const p = await signIn('08030000003'); await go(p, '#/explore/post');
    const [chooser] = await Promise.all([p.waitForEvent('filechooser', { timeout: 8000 }).catch(() => null), p.getByText('Add photos', { exact: true }).first().click()]);
    if (chooser) { await chooser.setFiles([mk(1), mk(2), mk(3)]); await p.waitForTimeout(1500); }
    await fillPost(p);
    if (n === 'p3') { await p.getByText('Post my flat', { exact: true }).first().click(); await p.waitForTimeout(3500); }
    await shot(p, n);
  }
}

// pairs: mock | app
const ctx = await browser.newContext({ viewport: { width: 800, height: 812 } });
const page = await ctx.newPage();
for (const n of ALL.filter(want)) {
  if (!existsSync(`${OUT}app-${n}.png`)) continue;
  const a = readFileSync(`${OUT}mock-${n}.png`).toString('base64');
  const b = readFileSync(`${OUT}app-${n}.png`).toString('base64');
  await page.setContent(`<body style="margin:0;background:#888;display:flex;gap:20px"><img src="data:image/png;base64,${a}"><img src="data:image/png;base64,${b}"></body>`);
  await page.waitForTimeout(300);
  await page.screenshot({ path: `${OUT}pair-${n}.png`, clip: { x: 0, y: 0, width: 800, height: 812 } });
}
await browser.close();
