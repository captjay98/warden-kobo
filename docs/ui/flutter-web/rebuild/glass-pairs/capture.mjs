// Glass pairs: phones of docs/ui/mocks/mai-gida-glass.html vs the app build at /app/ (390x812, DPR 1).
// Usage: node capture.mjs [nav-lettings nav-inbox pay flat explore filters flat-rt ...]. Writes mock-X.png, app-X.png, pair-X.png here. Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/playwright/index.mjs';
import { readFileSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app/`;
const OUT = new URL('.', import.meta.url).pathname;
const MOCK = 'file:///Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida-glass.html';
const PW = 'maigida-local-1';
const browser = await chromium.launch({ executablePath: process.env.CHROME });
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);
// name -> [mock data-shot, app route, login phone, extra]
const ALL = {
  'nav-lettings': ['nav-b-lettings', '#/holds', '08030000001'],
  'nav-inbox': ['nav-b-inbox', '#/inbox', '08030000001'],
  pay: ['glass-10-tenant-pay', '#/lettings/MG-KD-757AA3/deed', '08030000001'],
  flat: ['glass-flat-detail', '#/explore/23', '08030000003'],
  explore: ['glass-explore', '#/explore', '08030000003'],
  filters: ['glass-filters-sheet', '#/explore', '08030000003', 'filters'],
  'flat-rt': ['glass-flat-detail-reduced-transparency', '#/explore/23', '08030000003', 'solid'],
};

async function open(reduced = false) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: reduced ? 'reduce' : 'no-preference' });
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
async function go(page, hash, wait = 3000) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(wait); }

{ // mocks
  const ctx = await browser.newContext({ viewport: { width: 700, height: 900 }, deviceScaleFactor: 1 });
  const page = await ctx.newPage();
  await page.goto(MOCK, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  for (const [n, [shot]] of Object.entries(ALL)) {
    if (!want(n)) continue;
    const p = page.locator(`[data-shot="${shot}"] .phone`);
    await p.evaluate((el) => { el.style.boxShadow = 'none'; el.style.borderRadius = '0'; el.style.border = '0'; });
    await p.screenshot({ path: `${OUT}mock-${n}.png` });
  }
  await ctx.close();
}

for (const [n, [, route, phone, extra]] of Object.entries(ALL)) {
  if (!want(n)) continue;
  const page = await open(extra === 'solid');
  await go(page, '#/auth/sign-in');
  await fill(page, 0, phone); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(2500);
  await go(page, route, 7000);
  if (extra === 'filters') { await page.getByText('Filters', { exact: true }).first().click({ force: true }); await page.waitForTimeout(1500); }
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(800);
  await page.screenshot({ path: `${OUT}app-${n}.png` });
  // pair: mock left, app right
  const a = readFileSync(`${OUT}mock-${n}.png`).toString('base64');
  const b = readFileSync(`${OUT}app-${n}.png`).toString('base64');
  const ctx = await browser.newContext({ viewport: { width: 800, height: 812 } });
  const pg = await ctx.newPage();
  await pg.setContent(`<body style="margin:0;display:flex;gap:20px;background:#888"><img src="data:image/png;base64,${a}"><img src="data:image/png;base64,${b}"></body>`);
  await pg.screenshot({ path: `${OUT}pair-${n}.png` });
  await ctx.close();
  await page.context().close();
}
await browser.close();
