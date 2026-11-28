// Web shell phase 1 captures.
//   ORIGIN=http://127.0.0.1:8214 OUT=<dir>/ node capture.mjs phone   -> 390x812 sign-in and My lettings from /before/ and /app/ (then cmp)
//   ORIGIN=... OUT=... node capture.mjs wide                         -> 1440/1024/768 x light/dark: Today, workspace, command bar, hidden dock
// Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';

const ORIGIN = process.env.ORIGIN;
const OUT = process.env.OUT;
const MODE = process.argv[2];
const PW = 'maigida-local-1';
const PHONE = process.env.PHONE || '08030000003'; // Agent Bala: tenant, landlord and agent lettings
if (!ORIGIN || !OUT) throw new Error('set ORIGIN and OUT');
const browser = await chromium.launch();

async function open(base, w, h, scheme) {
  const ctx = await browser.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 1, reducedMotion: 'reduce', colorScheme: scheme });
  const page = await ctx.newPage();
  await page.goto(`${ORIGIN}${base}`);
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
async function go(page, hash) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(2200); }
async function shot(page, name) {
  await page.mouse.move(2, 2);
  await page.evaluate(() => document.activeElement?.blur?.());
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  await page.screenshot({ path: `${OUT}${name}.png` });
  console.log('shot', name);
}
async function signIn(page) {
  await go(page, '#/auth/sign-in');
  await fill(page, 0, PHONE); await fill(page, 1, PW);
  await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(3500);
  if (await page.getByText('not right').count()) throw new Error('sign-in refused');
}
async function firstRef() {
  const l = await fetch(`${ORIGIN}/api/v1/auth/login`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ phone: PHONE, password: PW }) });
  const token = (await l.json()).data.token;
  const r = await fetch(`${ORIGIN}/api/v1/lettings?status=needs_me&per_page=5`, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } });
  const d = (await r.json()).data;
  console.log('counts', JSON.stringify(d.counts), 'refs', d.lettings.map((x) => x.ref).join(','));
  return d.lettings[0]?.ref;
}

if (MODE === 'phone') {
  for (const [tag, base] of [['before', '/before/'], ['after', '/app/']]) {
    const page = await open(base, 390, 812, 'light');
    await go(page, '#/auth/sign-in');
    await shot(page, `${tag}-390-signin`);
    await signIn(page);
    await go(page, '#/holds');
    await shot(page, `${tag}-390-holds`);
    await page.context().close();
  }
} else {
  const ref = await firstRef();
  for (const scheme of ['light', 'dark']) {
    for (const [w, h] of [[1440, 900], [1024, 800], [768, 900]]) {
      const page = await open('/app/', w, h, scheme);
      await signIn(page);
      await go(page, '#/today');
      await shot(page, `w${w}-${scheme}-today`);
      await go(page, '#/lettings');
      await shot(page, `w${w}-${scheme}-lettings`);
      if (ref) { await go(page, `#/lettings/${ref}`); await shot(page, `w${w}-${scheme}-detail`); }
      if (w === 1440 && scheme === 'light') {
        await page.keyboard.press('/');
        await page.waitForTimeout(800);
        await shot(page, `w${w}-${scheme}-command`);
        await page.keyboard.press('Escape');
        await page.waitForTimeout(500);
        await page.mouse.move(700, 500);
        for (let i = 0; i < 6; i++) { await page.mouse.wheel(0, 300); await page.waitForTimeout(200); }
        await page.waitForTimeout(600);
        await shot(page, `w${w}-${scheme}-dock-hidden`);
      }
      await page.context().close();
    }
  }
}
await browser.close();
