// Compare round 8 phones: app at W x 812 in SCHEME. Env: W (390), SCHEME (light|dark). Args: screen numbers. Output app-<scheme>-<W>-NN.png + overflow/console log lines.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/compare-r9/';
const BASE = 'http://127.0.0.1:8210/app/';
const W = Number(process.env.W || 390); const SCHEME = process.env.SCHEME || 'light';
const PW = 'maigida-local-1';
const browser = await chromium.launch();
const which = process.argv.slice(2);
const want = (n) => which.length === 0 || which.includes(n);
const logs = [];
async function open() {
  const ctx = await browser.newContext({ viewport: { width: W, height: 812 }, deviceScaleFactor: 1, reducedMotion: 'reduce', colorScheme: SCHEME });
  const page = await ctx.newPage();
  page.on('console', (m) => { if (['error', 'warning'].includes(m.type())) logs.push(`console ${m.type()}: ${m.text().slice(0, 200)}`); });
  page.on('pageerror', (e) => logs.push(`pageerror: ${String(e).slice(0, 200)}`));
  await page.goto(BASE);
  await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
  await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(800);
  return page;
}
async function fill(page, i, text) {
  const el = page.locator('input:visible, textarea:visible').nth(i);
  await el.click(); await page.waitForTimeout(300); await page.keyboard.type(text, { delay: 20 });
}
async function go(page, hash) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(2200); }
async function shot(page, n) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  const sw = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
  await page.screenshot({ path: `${OUT}app-${SCHEME}-${W}-${n}.png` });
  console.log('shot', n, 'scrollWidth', sw.join('/'));
}
async function signIn(phone) {
  const page = await open();
  await go(page, '#/auth/sign-in');
  await fill(page, 0, phone); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(3000);
  return page;
}
const S = {
  '01': async () => { const p = await open(); await go(p, '#/auth/sign-up'); await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, '0803 442 1908'); await fill(p, 2, PW); return p; },
  '02': async () => { const p = await open(); await go(p, '#/auth/sign-in'); await fill(p, 0, '0803 442 1908'); await fill(p, 1, PW); return p; },
  '03': async () => { const p = await open(); await go(p, '#/auth/sign-up'); const ph = '08035' + String(Math.floor(Math.random() * 1e6)).padStart(6, '0'); await fill(p, 0, 'Hajiya Amina Sani'); await fill(p, 1, ph); await fill(p, 2, PW); await p.getByText(/Create account|Sign up|Continue/i).last().click().catch(() => {}); await p.waitForTimeout(3000); return p; },
  '04': async () => { const p = await signIn('08030000002'); await go(p, '#/verify/bank'); await fill(p, 0, '0041928821'); await p.waitForTimeout(2000); return p; },
  '05': async () => { const p = await signIn('08030000002'); await go(p, '#/verify/property'); await fill(p, 0, '4501-8829-310'); await p.waitForTimeout(2000); return p; },
  '06': async () => { const p = await signIn('08030000003'); await go(p, '#/check'); await fill(p, 0, '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k.'); await p.getByText('Check').last().click().catch(() => {}); await p.waitForTimeout(2500); return p; },
  '07': async () => { const p = await signIn('08030000003'); await go(p, '#/lettings/new'); await fill(p, 0, '1200000'); await p.waitForTimeout(800); return p; },
  '08': async () => { const p = await signIn('08030000003'); await go(p, '#/check'); await fill(p, 0, '2 bedroom flat at Barnawa GRA, Kaduna. Rent ₦1,200,000 per year, agency fee 10%, legal fee 10%, caution ₦50,000.'); await p.getByText('Turn into safe MaiGida hold').last().click(); await p.waitForTimeout(3500); return p; },
  '09': async () => { const p = await signIn('08030000002'); await go(p, '#/lettings/' + (process.env.R09 || 'MG-KD-1EF81A') + '/lock'); return p; },
  '10': async () => { const p = await signIn('08030000001'); await go(p, '#/lettings/' + (process.env.R10 || 'MG-KD-757AA3') + '/deed'); await p.waitForTimeout(3000); return p; },
  '11': async () => { const p = await signIn('08030000001'); await go(p, '#/lettings/' + (process.env.R11 || 'MG-KD-C9CD41') + '/checkout'); return p; },
  '12': async () => { const p = await signIn('08030000002'); await go(p, '#/lettings/MG-KD-8E9AC4/keys-ready'); return p; },
  '13': async () => { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-FE6D94/codes'); return p; },
  '14': async () => { const p = await signIn('08030000003'); await go(p, '#/lettings/MG-KD-FE6D94/keypad'); return p; },
  '15': async () => { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-FC-BBFAE8/dispute'); return p; },
  '16': async () => { const p = await signIn('08030000005'); await go(p, '#/lettings/MG-KD-00D063/resolve'); return p; },
  '17': async () => { const p = await signIn('08030000001'); await go(p, '#/lettings/MG-KD-C1D416/receipt'); return p; },
  '18': async () => { const p = await signIn('08030000004'); await go(p, '#/holds'); return p; },
  '19': async () => { const p = await signIn('08030000004'); await go(p, '#/inbox'); return p; },
  '20': async () => { const p = await signIn('08030000004'); await go(p, '#/settings'); return p; },
};
for (const n of Object.keys(S)) {
  if (!want(n)) continue;
  try { const p = await S[n](); await shot(p, n); await p.context().close(); } catch (e) { console.log('FAIL', n, String(e).slice(0, 200)); }
}
console.log('LOGS', logs.length); logs.slice(0, 30).forEach((l) => console.log(l));
await browser.close();
