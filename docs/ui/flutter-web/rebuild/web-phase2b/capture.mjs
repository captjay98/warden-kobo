// Web phase 2b captures.
//   ORIGIN=http://127.0.0.1:8216 OUT=<dir>/ node capture.mjs <set> [scheme] [width]
//   sets: owner   Bala (caretaker, landlord): flat detail, post flat steps, new letting, check quote, settings, lock pane, keypad pane
//         tenant  Amina (tenant): pay pane, codes pane (visible, then hidden after 31 s), receipt pane
//         bar     top bar at 960, 1024, 1100, 1440
//         phone   390 sign-in and My lettings from /before/ and /app/ (then cmp)
// Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';

const ORIGIN = process.env.ORIGIN;
const OUT = process.env.OUT;
const SET = process.argv[2];
const SCHEME = process.argv[3] || 'light';
const WIDTH = Number(process.argv[4] || 1440);
const PW = 'maigida-local-1';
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
  await page.keyboard.type(text, { delay: 30 });
  await page.waitForTimeout(200);
}
async function go(page, hash, wait = 2600) { await page.evaluate((h) => { location.hash = h; }, hash); await page.waitForTimeout(wait); }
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
async function api(phone, path) {
  const l = await fetch(`${ORIGIN}/api/v1/auth/login`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ phone, password: PW }) });
  const token = (await l.json()).data.token;
  const r = await fetch(`${ORIGIN}/api/v1${path}`, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } });
  return (await r.json()).data;
}
async function refFor(phone, role, next) {
  const d = await api(phone, '/lettings?per_page=100');
  return d.lettings.find((x) => x.my_role === role && x.next_action === next)?.ref;
}

const tag = (w) => `${w}-${SCHEME}`;

if (SET === 'owner') {
  const bala = '08030000003';
  const listings = (await api(bala, '/listings')).listings;
  const verified = listings.find((x) => x.verification_status === 'verified') || listings[0];
  const lockRef = await refFor(bala, 'landlord', 'Lock bank');
  const keypadRef = await refFor(bala, 'caretaker', "Enter the tenant's code");
  console.log('flat', verified?.id, 'lock', lockRef, 'keypad', keypadRef);
  const page = await open('/app/', WIDTH, 900, SCHEME);
  await signIn(page, bala);
  await go(page, `#/explore/${verified.id}`); await shot(page, `flat-detail-${tag(WIDTH)}`);
  if (WIDTH === 1024 || WIDTH === 1440) { await go(page, '#/settings'); await shot(page, `settings-${tag(WIDTH)}`); }
  if (WIDTH === 1440) {
    await go(page, '#/post-flat'); await shot(page, `post-1-place-${tag(WIDTH)}`);
    await fill(page, 0, '2-bed flat, Barnawa GRA'); await fill(page, 1, 'Kaduna'); await fill(page, 3, '12 Kachia Road');
    await shot(page, `post-1-filled-${tag(WIDTH)}`);
    await page.getByText('Next: amounts').first().click(); await page.waitForTimeout(1500);
    await fill(page, 0, '2500000'); await fill(page, 1, '500000'); await fill(page, 2, '250000'); await fill(page, 3, '375000');
    await page.waitForTimeout(1500);
    await shot(page, `post-2-amounts-${tag(WIDTH)}`);
    await page.getByText('Next: review').first().click(); await page.waitForTimeout(1500);
    await shot(page, `post-3-review-${tag(WIDTH)}`);
    await page.getByText('Back').first().click(); await page.waitForTimeout(1500);
    await shot(page, `post-2-back-${tag(WIDTH)}`);

    await go(page, '#/lettings/new');
    await fill(page, 0, '2500000'); await page.waitForTimeout(2500);
    await shot(page, `new-letting-${tag(WIDTH)}`);

    await go(page, '#/check');
    await fill(page, 0, '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% ₦375,000, legal ₦250,000, caution ₦375,000, inspection fee ₦50,000');
    await page.waitForTimeout(4000);
    await shot(page, `check-quote-${tag(WIDTH)}`);

    if (lockRef) { await go(page, `#/lettings/${lockRef}/lock`, 8000); await shot(page, `pane-lock-${tag(WIDTH)}`); }
    if (keypadRef) { await go(page, `#/lettings/${keypadRef}/keypad`, 8000); await shot(page, `pane-keypad-${tag(WIDTH)}`); }
  }
  await page.context().close();
} else if (SET === 'tenant') {
  const amina = '08030000001';
  const payRef = await refFor(amina, 'tenant', 'Send rest by transfer');
  const codesRef = await refFor(amina, 'tenant', 'Test the keys');
  const doneRef = (await api(amina, '/lettings?per_page=100')).lettings.find((x) => x.deal_state === 'completed_released')?.ref;
  console.log('pay', payRef, 'codes', codesRef, 'done', doneRef);
  const page = await open('/app/', WIDTH, 900, SCHEME);
  await signIn(page, amina);
  if (payRef) { await go(page, `#/lettings/${payRef}/checkout`, 8000); await shot(page, `pane-pay-${tag(WIDTH)}`); }
  if (codesRef) {
    await go(page, `#/lettings/${codesRef}/codes`, 8000); await page.waitForTimeout(1500);
    await shot(page, `pane-codes-${tag(WIDTH)}`);
    await page.waitForTimeout(31000);
    await shot(page, `pane-codes-hidden-${tag(WIDTH)}`);
  }
  if (doneRef) { await go(page, `#/lettings/${doneRef}/receipt`, 8000); await shot(page, `pane-receipt-${tag(WIDTH)}`); }
  await page.context().close();
} else if (SET === 'bar') {
  for (const w of [960, 1024, 1100, 1440]) {
    const page = await open('/app/', w, 700, SCHEME);
    await signIn(page, '08030000003');
    await go(page, '#/lettings');
    await page.screenshot({ path: `${OUT}bar-${w}-${SCHEME}.png`, clip: { x: 0, y: 0, width: w, height: 130 } });
    console.log('bar', w);
    await page.context().close();
  }
} else if (SET === 'phone1') {
  // One build, named by argv[3] (`old` or `new`): 390 sign-in and My lettings, to cmp across a swap of public/app.
  const t = process.argv[3];
  const page = await open('/app/', 390, 812, 'light');
  await go(page, '#/auth/sign-in');
  await shot(page, `${t}-390-signin`);
  await signIn(page, '08030000003');
  await go(page, '#/holds', 10000);
  await shot(page, `${t}-390-holds`);
  await page.context().close();
} else if (SET === 'phone') {
  for (const [t, base] of [['before', '/before/'], ['after', '/app/']]) {
    const page = await open(base, 390, 812, 'light');
    await go(page, '#/auth/sign-in');
    await shot(page, `${t}-390-signin`);
    await signIn(page, '08030000003');
    await go(page, '#/holds');
    await shot(page, `${t}-390-holds`);
    await page.context().close();
  }
}
await browser.close();
