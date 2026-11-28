// Round 4: 7 glass-mock phones vs app. Glass states use reducedMotion no-preference; the reduced-transparency one uses reduce.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { writeFileSync, readFileSync } from 'node:fs';

const ORIGIN = 'http://127.0.0.1:8210';
const BASE = `${ORIGIN}/app/`;
const OUT = new URL('.', import.meta.url).pathname;
const MOCK = 'file:///Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida-glass.html';
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const SHOTS = [
  ['nav-b-lettings', 'g1'], ['nav-b-inbox', 'g2'], ['glass-10-tenant-pay', 'g3'], ['glass-flat-detail', 'g4'],
  ['glass-explore', 'g5'], ['glass-filters-sheet', 'g6'], ['glass-flat-detail-reduced-transparency', 'g7'],
];
async function open(reduce) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: reduce ? 'reduce' : 'no-preference' });
  const page = await ctx.newPage();
  await page.goto(BASE);
  await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
  await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(800);
  return page;
}
async function fill(page, i, text) { const el = page.locator('input:visible, textarea:visible').nth(i); await el.focus(); await el.fill(''); await page.keyboard.type(text, { delay: 15 }); }
async function go(page, hash, wait = 3000) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(wait); }
async function shot(page, name) { await page.mouse.move(2, 2); await page.evaluate(() => document.fonts.ready); await page.waitForTimeout(1200); await page.screenshot({ path: `${OUT}app-${name}.png` }); }
async function signIn(phone, reduce = false) {
  const page = await open(reduce); await go(page, '#/auth/sign-in', 2200);
  await fill(page, 0, phone); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click(); await page.waitForTimeout(2500); return page;
}
{
  const ctx = await browser.newContext({ viewport: { width: 700, height: 900 }, deviceScaleFactor: 1 });
  const page = await ctx.newPage(); await page.goto(MOCK, { waitUntil: 'load' }); await page.evaluate(() => document.fonts.ready);
  for (const [s, n] of SHOTS) {
    // data-shot names repeat in section 2 (nav-current-lettings); the nav-b ones are unique.
    const p = page.locator(`[data-shot="${s}"] .phone`).first();
    await p.evaluate((el) => { el.style.boxShadow = 'none'; el.style.borderRadius = '0'; el.style.border = '0'; });
    await p.screenshot({ path: `${OUT}mock-${n}.png` });
  }
  await ctx.close();
}
{ const p = await signIn('08030000004'); await go(p, '#/holds'); await shot(p, 'g1'); }
{ const p = await signIn('08030000004'); await go(p, '#/inbox'); await shot(p, 'g2'); }
{ const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-757AA3/deed'); await shot(p, 'g3'); }
{ const p = await signIn('08030000003'); await go(p, '#/explore/23', 3500); await shot(p, 'g4'); }
{ const p = await signIn('08030000003'); await go(p, '#/explore'); await p.getByText('Kaduna', { exact: true }).first().click({ force: true }).catch(() => {}); await p.waitForTimeout(1500); await shot(p, 'g5'); await p.getByText('Filters', { exact: true }).first().click({ force: true }).catch(() => {}); await p.waitForTimeout(1500); await shot(p, 'g6'); }
{ const p = await signIn('08030000003', true); await go(p, '#/explore/23', 3500); await shot(p, 'g7'); }
const ctx = await browser.newContext({ viewport: { width: 800, height: 812 } });
const page = await ctx.newPage();
for (const [, n] of SHOTS) {
  const a = readFileSync(`${OUT}mock-${n}.png`).toString('base64');
  const b = readFileSync(`${OUT}app-${n}.png`).toString('base64');
  await page.setContent(`<body style="margin:0;background:#888;display:flex;gap:20px"><img src="data:image/png;base64,${a}"><img src="data:image/png;base64,${b}"></body>`);
  await page.waitForTimeout(300);
  await page.screenshot({ path: `${OUT}pair-${n}.png`, clip: { x: 0, y: 0, width: 800, height: 812 } });
}
await browser.close();
