import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
const BASE = 'http://127.0.0.1:8210/app-i/';
const OUT = new URL('.', import.meta.url).pathname;
const PW = 'maigida-local-1';
const browser = await chromium.launch();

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
const boxes = (page) => page.locator('input, textarea');
async function fill(page, i, text) {
  const el = boxes(page).nth(i);
  await el.focus();
  await el.fill('');
  await page.keyboard.type(text, { delay: 15 });
}
async function go(page, hash) {
  await page.evaluate((h) => { location.hash = h; }, hash);
  await page.waitForTimeout(1500);
}
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.waitForTimeout(600);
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
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);

if (want('01')) { const p = await open(); await go(p, '#/auth/sign-up'); await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, '0803 442 1908'); await fill(p, 2, PW); await shot(p, '01'); }
if (want('02')) { const p = await open(); await go(p, '#/auth/sign-in'); await fill(p, 0, '0803 442 1908'); await fill(p, 1, PW); await shot(p, '02'); }
if (want('03')) {
  const p = await open();
  await go(p, '#/auth/sign-up');
  const phone = '08035' + String(Math.floor(Math.random() * 1e6)).padStart(6, '0');
  await fill(p, 0, 'Hajiya Amina Sani');
  await fill(p, 1, phone);
  await fill(p, 2, PW);
  await p.getByText(/Create account|Sign up|Continue/i).last().click().catch(() => {});
  await p.waitForTimeout(3000);
  await shot(p, '03');
}
if (want('04')) { const p = await signIn('08030000002'); await go(p, '#/verify/bank'); await fill(p, 0, '0041928821'); await p.waitForTimeout(2000); await shot(p, '04'); }
if (want('05')) { const p = await signIn('08030000002'); await go(p, '#/verify/property'); await fill(p, 0, '4501-8829-310'); await p.waitForTimeout(2000); await shot(p, '05'); }
if (want('06')) {
  const p = await signIn('08030000003');
  await go(p, '#/check');
  await fill(p, 0, '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k.');
  await p.getByText('Check').last().click().catch(() => {});
  await p.waitForTimeout(2500);
  await shot(p, '06');
}
if (want('07')) { const p = await signIn('08030000003'); await go(p, '#/lettings/new'); await fill(p, 0, '1200000'); await p.waitForTimeout(800); await shot(p, '07'); }
await browser.close();
