// Web phase 2 captures (Explore, Inbox, Resolver, Post a flat).
//   ORIGIN=http://127.0.0.1:8215 OUT=<dir>/ node capture.mjs
// Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';

const ORIGIN = process.env.ORIGIN;
const OUT = process.env.OUT;
const PW = 'maigida-local-1';
if (!ORIGIN || !OUT) throw new Error('set ORIGIN and OUT');
const browser = await chromium.launch();

async function open(w, h, scheme) {
  const ctx = await browser.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 1, reducedMotion: 'reduce', colorScheme: scheme });
  const page = await ctx.newPage();
  await page.goto(`${ORIGIN}/app/`);
  await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 });
  await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(800);
  return page;
}
async function fill(page, i, text) {
  const el = page.locator('input:visible, textarea:visible').nth(i);
  await el.click(); await page.waitForTimeout(400);
  await page.keyboard.type(text, { delay: 40 });
  await page.waitForTimeout(200);
}
async function go(page, hash) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(2500); }
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  await page.screenshot({ path: `${OUT}${name}.png` });
  console.log('shot', name);
}
async function signIn(page, phone) {
  await go(page, '#/auth/sign-in');
  await fill(page, 0, phone); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(3500);
  if (await page.getByText('not right').count()) throw new Error('sign-in refused');
}

const BALA = '08030000003';
const RESOLVER = '08030000004';
for (const scheme of ['light', 'dark']) {
  for (const [w, h] of [[1440, 900], [1024, 800], [768, 900]]) {
    const wide = w === 1440;
    if (!wide && scheme === 'dark') continue;
    const page = await open(w, h, scheme);
    await signIn(page, BALA);
    await go(page, '#/explore');
    await shot(page, `w${w}-${scheme}-explore`);
    if (wide) {
      await go(page, '#/explore?state=KD&beds=2');
      await shot(page, `w${w}-${scheme}-explore-filtered`);
    }
    await go(page, '#/inbox');
    await shot(page, `w${w}-${scheme}-inbox`);
    if (wide) {
      const row = page.getByText(/Keys ready|Transfer|Notice|Payment/).first();
      if (await row.count()) { await row.click(); await page.waitForTimeout(1200); }
      await shot(page, `w${w}-${scheme}-inbox-open`);
      await go(page, '#/post-flat');
      await shot(page, `w${w}-${scheme}-post-empty`);
      // rent is the 7th text input on the form (title, city, estate, street, unit, bedrooms, then amounts)
      await fill(page, 6, '2500000');
      await fill(page, 7, '500000');
      await page.waitForTimeout(1800);
      await shot(page, `w${w}-${scheme}-post-live`);
    }
    await page.context().close();
  }
  const page = await open(1440, 900, scheme);
  await signIn(page, RESOLVER);
  await go(page, '#/resolver');
  await shot(page, `w1440-${scheme}-resolver`);
  const q = page.getByText(/MG-/).first();
  if (await q.count()) { await q.click(); await page.waitForTimeout(2500); }
  await shot(page, `w1440-${scheme}-resolver-case`);
  await page.context().close();
}
await browser.close();
