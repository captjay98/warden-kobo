// Desktop misc + Appearance persistence. node d2.mjs <set>
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { appendFileSync } from 'node:fs';
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/compare-r9/d/';
const NET = '/Users/captjay98/projects/warden-kobo/.tmp/r8-net2.jsonl';
const SET = process.argv[2];
const browser = await chromium.launch();
const go = async (p, h, w = 3000) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); };
const shot = async (p, n) => { await p.mouse.move(2, 2); await p.waitForTimeout(900); await p.screenshot({ path: `${OUT}${n}.png` }); console.log('shot', n); };
async function open(w, h, scheme, phone) {
  const ctx = await browser.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce', colorScheme: scheme });
  const page = await ctx.newPage();
  page.on('response', async (r) => { try { if (r.url().includes('/api/')) appendFileSync(NET, JSON.stringify({ u: r.url(), s: r.status(), b: (await r.text()).slice(0, 20000) }) + '\n'); } catch {} });
  await page.goto('http://127.0.0.1:8210/app/');
  await page.waitForSelector('flt-glass-pane', { state: 'attached' }); await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await page.waitForTimeout(800);
  if (phone) {
    await go(page, '#/auth/sign-in', 2200);
    for (const [i, t] of [[0, phone], [1, 'maigida-local-1']]) { const e = page.locator('input:visible').nth(i); await e.click(); await page.waitForTimeout(300); await page.keyboard.type(t, { delay: 30 }); }
    await page.getByText('Sign in to MaiGida').first().click(); await page.waitForTimeout(4500);
  }
  return page;
}
const reopen = async (p) => { await p.reload(); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(6000); await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800); };
if (SET === 'misc') {
  for (const scheme of ['light', 'dark']) {
    const p = await open(1440, 900, scheme, '08030000003');
    await go(p, '#/explore', 4000); await shot(p, `explore-1440-${scheme}`);
    await go(p, '#/explore?state=Kaduna', 4000); await shot(p, `explore-kaduna-1440-${scheme}`);
    await go(p, '#/inbox', 4000); await shot(p, `inbox-1440-${scheme}`);
    if (scheme === 'light') { await go(p, '#/settings', 3500); await p.mouse.wheel(0, 900); await p.waitForTimeout(800); await shot(p, 'settings-scrolled-1440-light'); }
    await p.context().close();
  }
  const r = await open(1440, 900, 'light', '08030000005');
  console.log('resolver landing', await r.evaluate(() => location.hash));
  await go(r, '#/resolver', 5000); await shot(r, 'resolver-1440-light');
  await r.context().close();
  const t = await open(1440, 900, 'dark', '08030000001');
  await go(t, '#/lettings', 5000); await shot(t, 'tenant-lettings-1440-dark');
  await t.context().close();
} else if (SET === 'appearance2') {
  const q = await open(390, 812, 'light', '08030000004');
  await go(q, '#/settings', 3500);
  await q.getByText('Dark', { exact: true }).first().click(); await q.waitForTimeout(1500); await shot(q, 'app-choose-dark-on-light-phone');
  await reopen(q); await shot(q, 'app-dark-after-reload');
  await q.context().close();
} else if (SET === 'appearance') {
  const p = await open(390, 812, 'dark', '08030000004');
  await go(p, '#/settings', 3500); await shot(p, 'app-sys-dark-settings');
  await p.getByText('Light', { exact: true }).first().click(); await p.waitForTimeout(1500); await shot(p, 'app-choose-light-on-dark-phone');
  await reopen(p); await shot(p, 'app-light-after-reload');
  await go(p, '#/settings', 3000);
  await p.getByText('Follow my phone').first().click(); await p.waitForTimeout(1200);
  await p.context().close();
  const q = await open(390, 812, 'light', '08030000004');
  await go(q, '#/settings', 3500);
  await q.getByText('Dark', { exact: true }).first().click(); await q.waitForTimeout(1500); await shot(q, 'app-choose-dark-on-light-phone');
  await reopen(q); await shot(q, 'app-dark-after-reload');
  await go(q, '#/settings', 3000);
  await q.getByText('Follow my phone').first().click(); await q.waitForTimeout(1200);
  await q.context().close();
}
await browser.close();
